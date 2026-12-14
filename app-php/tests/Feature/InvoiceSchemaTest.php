<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_invoice_groups_multiple_items_and_preserves_sale_price_when_product_is_hidden(): void
    {
        $hiddenProduct = Product::factory()->hidden()->create([
            'stock_code' => 'SP-HIDDEN',
            'unit_price' => '25000.00',
        ]);

        $invoice = Invoice::create([
            'invoice_no' => '536365',
            'invoice_date' => '2026-12-01 08:26:00',
        ]);

        $invoice->items()->createMany([
            [
                'stock_code' => $hiddenProduct->stock_code,
                'quantity' => 2,
                'unit_price' => '18000.00',
            ],
            [
                'stock_code' => 'SP-OTHER',
                'quantity' => 1,
                'unit_price' => '32000.50',
            ],
        ]);

        $loaded = Invoice::with('items.product')->findOrFail($invoice->id);

        $this->assertCount(2, $loaded->items);
        $this->assertSame('18000.00', $loaded->items[0]->unit_price);
        $this->assertNotNull($loaded->items[0]->product);
        $this->assertFalse($loaded->items[0]->product->is_active);
    }

    public function test_duplicate_invoice_no_is_rejected(): void
    {
        Invoice::create([
            'invoice_no' => '536365',
            'invoice_date' => '2026-12-01 08:26:00',
        ]);

        $this->expectException(QueryException::class);

        Invoice::create([
            'invoice_no' => '536365',
            'invoice_date' => '2026-12-01 09:00:00',
        ]);
    }

    public function test_deleting_invoice_cascades_to_invoice_items(): void
    {
        $invoice = Invoice::create([
            'invoice_no' => '536366',
            'invoice_date' => '2026-12-01 08:28:00',
        ]);

        $item = $invoice->items()->create([
            'stock_code' => '22633',
            'quantity' => 6,
            'unit_price' => '1.85',
        ]);

        $invoice->delete();

        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
        $this->assertDatabaseMissing('invoice_items', ['id' => $item->id]);
    }
}
