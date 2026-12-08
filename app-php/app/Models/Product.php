<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'stock_code',
        'name',
        'unit_price',
        'is_active',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Đọc danh sách nhóm mã (gian hàng) thực tế đang có trong bảng products
     * và tính sẵn mã kế tiếp cộng dồn cho từng nhóm.
     *
     * @return array<string, array{prefix: string, count: int, next_code: string, sample_name: string}>
     */
    public static function stallGroupsFromDatabase(): array
    {
        $groups = [];

        $rows = static::query()
            ->orderBy('id')
            ->get(['stock_code', 'name']);

        foreach ($rows as $row) {
            if (preg_match('/^([A-Za-z0-9_]+)-(\d+)$/', (string) $row->stock_code, $matches) !== 1) {
                continue;
            }

            $prefix = $matches[1];
            $sequence = (int) $matches[2];
            $padWidth = max(2, strlen($matches[2]));

            if (! isset($groups[$prefix])) {
                $groups[$prefix] = [
                    'prefix' => $prefix,
                    'count' => 0,
                    'max_sequence' => 0,
                    'pad_width' => $padWidth,
                    'sample_name' => (string) $row->name,
                ];
            }

            $groups[$prefix]['count']++;
            if ($sequence > $groups[$prefix]['max_sequence']) {
                $groups[$prefix]['max_sequence'] = $sequence;
            }
            if ($padWidth > $groups[$prefix]['pad_width']) {
                $groups[$prefix]['pad_width'] = $padWidth;
            }
        }

        $result = [];
        foreach ($groups as $prefix => $group) {
            $nextNumber = str_pad(
                (string) ($group['max_sequence'] + 1),
                $group['pad_width'],
                '0',
                STR_PAD_LEFT
            );

            $result[$prefix] = [
                'prefix' => $prefix,
                'count' => $group['count'],
                'next_code' => $prefix.'-'.$nextNumber,
                'sample_name' => $group['sample_name'],
            ];
        }

        return $result;
    }

    /**
     * Tính mã hàng kế tiếp cộng dồn cho một tiền tố dựa trên dữ liệu thực tế trong DB.
     */
    public static function nextStockCodeForPrefix(string $prefix): string
    {
        $cleanPrefix = trim($prefix);
        $pattern = '/^'.preg_quote($cleanPrefix, '/').'-(\d+)$/';
        $maxSequence = 0;
        $padWidth = 2;

        $existingCodes = static::query()
            ->where('stock_code', 'like', $cleanPrefix.'-%')
            ->pluck('stock_code');

        foreach ($existingCodes as $code) {
            if (preg_match($pattern, (string) $code, $matches) === 1) {
                $sequence = (int) $matches[1];
                if ($sequence > $maxSequence) {
                    $maxSequence = $sequence;
                }
                $width = strlen($matches[1]);
                if ($width > $padWidth) {
                    $padWidth = $width;
                }
            }
        }

        return $cleanPrefix.'-'.str_pad((string) ($maxSequence + 1), $padWidth, '0', STR_PAD_LEFT);
    }

    public function formattedUnitPrice(): string
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $this->unit_price, 2), 2, '00');
        $wholeFormatted = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole) ?? $whole;

        return $fraction === '00'
            ? $wholeFormatted
            : $wholeFormatted.','.$fraction;
    }

    public function editableUnitPrice(): string
    {
        $raw = (string) $this->unit_price;

        return str_ends_with($raw, '.00')
            ? substr($raw, 0, -3)
            : $raw;
    }

    public function statusLabel(): string
    {
        return $this->is_active ? 'Đang bán' : 'Đã ẩn';
    }
}
