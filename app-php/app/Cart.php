<?php

namespace App;

use App\Models\Product;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class Cart
{
    public static function change(User $user, Closure $operation)
    {
        return DB::transaction(function () use ($user, $operation) {
            // Serialize changes even when the first item has no row to lock yet.
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            return $operation($user->cartItems());
        }, 3);
    }

    public static function price(User $user, bool $lock = false): array
    {
        $query = $user->cartItems()->orderBy('sku_id');
        $rows = ($lock ? $query->lockForUpdate() : $query)->get();

        return self::buildPricing($rows, $lock);
    }

    public static function priceSingle(int $productId, int $skuId, int $quantity, ?string $quotedPrice = null, bool $lock = false): array
    {
        $rows = collect([(object) [
            'id' => 0,
            'product_id' => $productId,
            'sku_id' => $skuId,
            'quantity' => $quantity,
            'quoted_price' => $quotedPrice,
        ]]);

        return self::buildPricing($rows, $lock);
    }

    private static function buildPricing($rows, bool $lock): array
    {
        $query = Product::whereKey($rows->pluck('product_id'))->orderBy('id')
            ->with(['skus' => fn ($q) => $q->orderBy('id')->when($lock, fn ($q) => $q->lockForUpdate())]);
        $products = ($lock ? $query->lockForUpdate() : $query)->get()->keyBy('id');
        $items = $snapshot = [];
        $total = 0;
        $available = $rows->isNotEmpty();
        foreach ($rows as $row) {
            $id = $row->product_id;
            $lineId = $row->id;
            $product = $products->get($id);
            $sku = $product?->skus->find($row->sku_id);
            $quantity = $row->quantity;
            $price = (int) str_replace('.', '', $sku?->unit_price ?? '0');
            $changed = $row->quoted_price !== null && $row->quoted_price !== $sku?->unit_price;
            $valid = $product?->is_active && $sku?->sellable() && $quantity >= 1 && $quantity <= min(999, $sku->stock);
            $available = $available && $valid && ! $changed;
            $snapshot[] = [$lineId, $id, $quantity, $price, $product?->name, $product?->is_active,
                $sku?->id, $sku?->code, $sku?->label, $sku?->unit, $sku?->attributes_json,
                $sku?->stock, $sku?->is_active, $changed];
            $subtotal = $quantity * $price;
            $total += $subtotal;
            $items[] = compact('id', 'lineId', 'product', 'sku', 'quantity', 'subtotal', 'valid', 'changed');
        }

        $version = hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));

        return compact('items', 'total', 'available', 'version');
    }

    public static function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.sprintf('%02d', $cents % 100);
    }

    public static function display(string $amount): string
    {
        return number_format((float) $amount, floor((float) $amount) === (float) $amount ? 0 : 2, ',', '.').' đ';
    }
}
