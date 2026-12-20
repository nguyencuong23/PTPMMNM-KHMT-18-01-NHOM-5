<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ImportOnlineRetailProductsTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_import_randomizes_stock_by_default_and_preserves_existing_codes_in_append_mode(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $existing = Product::factory()->hidden()->create(['stock_code' => 'SP01']);
        $existing->skus()->update(['stock' => 7]);
        $base = base_path();
        $dir = sys_get_temp_dir().'/retail-'.bin2hex(random_bytes(8));
        mkdir($dir.'/dataset', 0700, true);
        $path = $dir.'/dataset/Online Retail.xlsx';

        try {
            $writer = new Writer;
            $writer->openToFile($path);
            $writer->addRow(Row::fromValues(['InvoiceNo', 'StockCode', 'Description', 'Quantity', 'InvoiceDate', 'UnitPrice']));
            foreach (['SP01', 'SP02'] as $code) {
                $writer->addRow(Row::fromValuesWithStyles(
                    [123, $code, 'New name', 3, new DateTimeImmutable('2020-01-01'), 2],
                    null, [4 => (new Style)->setFormat('yyyy-mm-dd')]
                ));
            }
            $writer->close();
            $this->app->setBasePath($dir.'/app-php');
            $command = 'products:import-online-retail '.$owner->username;
            $this->artisan($command.' --stock=-1')->assertFailed();
            $this->artisan($command.' --stock=1.5')->assertFailed();
            $this->artisan($command)->assertSuccessful();
            $this->assertSame(7, $existing->skus()->first()->stock);
            $this->assertTrue(\App\Models\Sku::where('code', 'SP02')->whereBetween('stock', [10, 100])->exists());
            $this->artisan($command.' --mode=overwrite')->assertSuccessful();
            $this->assertSame(1, \App\Models\Sku::whereBetween('stock', [10, 100])->count());
            $this->artisan($command.' --mode=overwrite --stock=0')->assertSuccessful();
            $this->assertSame(7, $existing->skus()->first()->stock);
            $this->artisan($command.' --mode=overwrite --stock=random')->assertSuccessful();
            $this->assertSame(1, \App\Models\Sku::whereBetween('stock', [10, 100])->count());
            $this->assertFalse($existing->is_active);
            $this->assertDatabaseCount('products', 2);
        } finally {
            $this->app->setBasePath($base);
            if (is_file($path)) {
                unlink($path);
            }
            rmdir($dir.'/dataset');
            rmdir($dir);
        }
    }
}
