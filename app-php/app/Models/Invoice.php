<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'invoice_no',
        'invoice_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_date' => 'datetime',
        ];
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function getRouteKeyName(): string
    {
        return 'invoice_no';
    }

    public function formattedInvoiceDate(): string
    {
        return $this->invoice_date?->format('d/m/Y H:i') ?? '';
    }

    public function formattedTotalAmount(): string
    {
        if (isset($this->total_amount)) {
            return InvoiceItem::formatMoney((float) $this->total_amount).' GBP';
        }

        $total = $this->items->sum(fn (InvoiceItem $item): float => $item->lineTotal());

        return InvoiceItem::formatMoney($total).' GBP';
    }
}
