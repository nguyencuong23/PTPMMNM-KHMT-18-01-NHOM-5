<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedDemoInvoicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_can_be_seeded_twice_without_changing_pair_counts(): void
    {
        $this->artisan('demo:seed-invoices')->assertSuccessful();
        $this->artisan('demo:seed-invoices')->assertSuccessful();

        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseCount('skus', 2);
        $this->assertDatabaseHas('skus', ['code' => 'DEMO-BC', 'stock' => 20]);
        $this->assertDatabaseHas('skus', ['code' => 'DEMO-KDR', 'stock' => 20]);
        $this->assertDatabaseCount('shipping_methods', 1);
        $this->assertDatabaseCount('invoices', 10);
        $this->assertDatabaseCount('invoice_items', 16);
        $this->assertDatabaseHas('products', ['stock_code' => 'DEMO-BC', 'unit_price' => 12000]);
        $this->assertDatabaseHas('products', ['stock_code' => 'DEMO-KDR', 'unit_price' => 25000]);
        $brush = InvoiceItem::where('stock_code', 'DEMO-BC')->pluck('invoice_id')->unique();
        $paste = InvoiceItem::where('stock_code', 'DEMO-KDR')->pluck('invoice_id')->unique();
        $this->assertCount(8, $brush);
        $this->assertCount(8, $paste);
        $this->assertCount(6, $brush->intersect($paste));
    }

    public function test_conflicting_invoice_rolls_back_the_whole_demo(): void
    {
        Invoice::create(['invoice_no' => 'DEMO010', 'invoice_date' => '2011-01-01']);

        $this->artisan('demo:seed-invoices')->assertFailed();

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('invoice_items', 0);
        $this->assertDatabaseHas('invoices', ['invoice_no' => 'DEMO010', 'invoice_date' => '2011-01-01 00:00:00']);
    }
}
