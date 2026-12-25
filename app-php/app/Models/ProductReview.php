<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class ProductReview extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'user_id',
        'rating',
        'comment',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formattedCreatedAt(): string
    {
        return $this->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') ?? '';
    }

    public function isEdited(): bool
    {
        return $this->created_at !== null
            && $this->updated_at !== null
            && $this->updated_at->gt($this->created_at);
    }

    public static function userHasEligiblePurchase(User $user, Product $product): bool
    {
        $lowerCode = strtolower($product->stock_code);

        return Order::query()
            ->where('orders.user_id', $user->id)
            ->where(function ($query): void {
                $query->whereNull('orders.status')
                    ->orWhereNotIn('orders.status', ['cancelled', 'delivery_failed']);
            })
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('order_cancellations')
                    ->whereColumn('order_cancellations.order_id', 'orders.id')
                    ->where('order_cancellations.status', 'approved');
            })
            ->whereExists(function ($query) use ($product, $lowerCode): void {
                $query->selectRaw('1')
                    ->from('order_items')
                    ->whereColumn('order_items.order_id', 'orders.id')
                    ->where(function ($itemQuery) use ($product, $lowerCode): void {
                        $itemQuery->where('order_items.product_id', $product->id)
                            ->orWhereRaw('LOWER(order_items.stock_code) = ?', [$lowerCode]);
                    });
            })
            ->exists();
    }

    /**
     * @return array{count: int, average: float, breakdown: array<int, int>}
     */
    public static function summaryForProduct(int $productId): array
    {
        $rows = self::query()
            ->select('rating', DB::raw('COUNT(*) as total'))
            ->where('product_id', $productId)
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $count = 0;
        $weighted = 0;

        foreach ($breakdown as $star => $_) {
            $n = (int) ($rows[$star] ?? 0);
            $breakdown[$star] = $n;
            $count += $n;
            $weighted += $star * $n;
        }

        return [
            'count' => $count,
            'average' => $count > 0 ? round($weighted / $count, 1) : 0.0,
            'breakdown' => $breakdown,
        ];
    }
}
