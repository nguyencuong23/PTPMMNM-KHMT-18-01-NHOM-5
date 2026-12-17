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

    public function formattedUnitPrice(): string
    {
        return InvoiceItem::formatMoney($this->unit_price).' VNĐ';

    }

    private static function catalog(): array
    {
        static $catalog;

        return $catalog ??= json_decode(file_get_contents(resource_path('catalog.vi.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function catalogTile(): int
    {
        return self::catalog()[$this->name][1] ?? 40;
    }

    public function statusLabel(): string
    {
        return $this->is_active ? 'Đang bán' : 'Đã ẩn';
    }
}
