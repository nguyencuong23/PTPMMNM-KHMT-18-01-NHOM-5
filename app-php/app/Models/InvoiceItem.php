<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'invoice_id',
        'stock_code',
        'quantity',
        'unit_price',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'stock_code', 'stock_code');
    }

    public static function formatMoney(string|float|int $amount): string
    {
        $normalized = number_format((float) $amount, 2, '.', '');
        [$whole, $fraction] = explode('.', $normalized, 2);
        $wholeFormatted = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole) ?? $whole;

        return $fraction === '00'
            ? $wholeFormatted
            : $wholeFormatted.','.$fraction;
    }

    public function formattedUnitPrice(): string
    {
        return self::formatMoney($this->unit_price).' GBP';
    }

    public function lineTotal(): float
    {
        return round(((float) $this->unit_price) * $this->quantity, 2);
    }

    public function formattedLineTotal(): string
    {
        return self::formatMoney($this->lineTotal()).' GBP';
    }
}
