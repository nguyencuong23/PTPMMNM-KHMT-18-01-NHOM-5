<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sku extends Model
{
    public const LOW_STOCK = 5;

    protected $fillable = ['product_id', 'code', 'label', 'attributes_json', 'unit', 'unit_price', 'photo_path', 'stock', 'is_active', 'is_primary'];

    protected $attributes = ['is_active' => true, 'is_primary' => false];

    protected function casts(): array
    {
        return ['attributes_json' => 'array', 'unit_price' => 'decimal:2', 'stock' => 'integer', 'is_active' => 'boolean', 'is_primary' => 'boolean'];
    }

    public function revision(): string
    {
        return hash('sha256', serialize($this->getRawOriginal()));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function photoPath(): string
    {
        return $this->photo_path ?: $this->product->photoPath();
    }

    public function sellable(): bool
    {
        return $this->is_active && $this->stock > 0 && $this->unit_price > 0;
    }

    public function formattedUnitPrice(): string
    {
        return $this->unit_price > 0 ? InvoiceItem::formatMoney($this->unit_price).' VNĐ' : 'Chưa có giá bán';
    }

    public function stockSummary(): array
    {
        [$level,$label] = match (true) {
            ! $this->is_active => ['inactive', 'Ngừng kinh doanh'],
            $this->stock === null => ['unknown', 'Chưa xác định tồn'],
            $this->stock <= 0 => ['out', 'Hết hàng'],
            $this->unit_price <= 0 => ['unpriced', 'Chưa có giá bán'],
            $this->stock <= self::LOW_STOCK => ['low', 'Sắp hết · còn '.$this->stock],
            default => ['high', 'Còn '.$this->stock.' '.($this->unit ?: 'sản phẩm')],
        };

        return ['qty' => $this->stock, 'level' => $level, 'label' => $label];
    }
}
