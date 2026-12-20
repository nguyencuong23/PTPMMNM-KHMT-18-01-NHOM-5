<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'product_id',
        'stock_code',
        'product_name',
        'quantity',
        'unit_price',
        'sku_id',
        'variant_label',
        'unit',
        'attributes_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'attributes_json' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function lineTotal(): float
    {
        return round(((float) $this->unit_price) * $this->quantity, 2);
    }

    public function formattedUnitPrice(): string
    {
        return InvoiceItem::formatMoney($this->unit_price).' VNĐ';
    }

    public function formattedLineTotal(): string
    {
        return InvoiceItem::formatMoney($this->lineTotal()).' VNĐ';
    }
}
