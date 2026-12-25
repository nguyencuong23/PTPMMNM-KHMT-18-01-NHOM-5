<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class AdminInvoiceImportTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    private function createOwner(): User
    {
        $owner = User::factory()->create();
        $owner->is_owner = true;
        $owner->save();

        return $owner;
    }

    public function test_guests_and_non_owners_cannot_access_invoice_pages(): void
    {
        $invoice = Invoice::create([
            'invoice_no' => '536365',
            'invoice_date' => '2026-12-01 08:26:00',
        ]);

        $this->get('/admin/invoices')->assertRedirect(route('login'));
        $this->get('/admin/invoices/import')->assertRedirect(route('login'));
        $this->post('/admin/invoices/import/preview', [])->assertRedirect(route('login'));
        $this->post('/admin/invoices/import/confirm', [])->assertRedirect(route('login'));
        $this->get("/admin/invoices/{$invoice->invoice_no}")->assertRedirect(route('login'));

        $customer = User::factory()->create();

        $this->actingAs($customer)->get('/admin/invoices')->assertForbidden();
        $this->actingAs($customer)->get('/admin/invoices/import')->assertForbidden();
        $this->actingAs($customer)->post('/admin/invoices/import/preview', [])->assertForbidden();
        $this->actingAs($customer)->post('/admin/invoices/import/confirm', [])->assertForbidden();
        $this->actingAs($customer)->get("/admin/invoices/{$invoice->invoice_no}")->assertForbidden();
    }

    public function test_preview_csv_filters_cancelled_returns_and_fees_without_writing_database(): void
    {
        $owner = $this->createOwner();

        $csv = implode("\n", [
            'InvoiceNo,StockCode,Description,Quantity,InvoiceDate,UnitPrice,CustomerID,Country',
            '536365,bc-01,Bàn chải,2,2026-12-01 08:26:00,20000,17850,Vietnam',
            '536365,kdr-01,Kem đánh răng,1,2026-12-01 08:26:00,30000,17850,Vietnam',
            '536365,bc-01,Dòng trả hàng,-1,2026-12-01 08:26:00,20000,17850,Vietnam',
            'C536379,bc-01,Hóa đơn hủy,-2,2026-12-01 09:00:00,20000,17850,Vietnam',
            '536365,BANK CHARGES,Phí ngân hàng,1,2026-12-01 08:26:00,15.00,17850,Vietnam',
            '536365,POST,Phí bưu điện,1,2026-12-01 08:26:00,10.00,17850,Vietnam',
            '536366,sp-err,Dòng lỗi giá,2,2026-12-01 08:30:00,abc,17850,Vietnam',
        ]);

        $file = UploadedFile::fake()->createWithContent('sales.csv', $csv);

        $response = $this->actingAs($owner)->followingRedirects()->post('/admin/invoices/import/preview', [
            'import_file' => $file,
        ]);

        $response->assertOk();
        $response->assertSee('Chưa ghi dữ liệu vào cơ sở dữ liệu');
        $response->assertSee('536365');
        $response->assertViewHas('preview', function (array $preview): bool {
            return $preview['new_invoices_count'] === 1
                && $preview['valid_rows_count'] === 2
                && $preview['skipped']['cancelled'] === 1
                && $preview['skipped']['returns'] === 1
                && $preview['skipped']['fees'] === 2
                && $preview['error_count'] === 1;
        });

        $this->actingAs($owner)
            ->get('/admin/invoices/import?tab=errors')
            ->assertOk()
            ->assertSee('Dòng 8');

        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('invoice_items', 0);
    }

    public function test_invalid_or_conflicting_rows_exclude_the_whole_invoice_until_corrected(): void
    {
        $this->actingAs($this->createOwner());
        $csv = "InvoiceNo,StockCode,Quantity,InvoiceDate,UnitPrice\n"
            ."A1,X,1,2010-01-01,1\nA1,Y,bad,2010-01-01,1\n"
            ."A2,X,1,2010-01-01,1\nA2,Y,1,2011-12-30,1\nA3,X,1,2010-01-01,1\n";
        foreach ([1, 4] as $valid) {
            $this->post('/admin/invoices/import/preview', [
                'import_file' => UploadedFile::fake()->createWithContent('test.csv', $csv),
            ])->assertRedirect();
            $preview = $this->get('/admin/invoices/import')->viewData('preview');
            $this->assertSame($valid, $preview['valid_rows_count']);
            $this->post('/admin/invoices/import/confirm', ['token' => session('invoice_import_preview.token')])
                ->assertSessionHas('status');
            if ($valid === 1) {
                $this->assertSame(2, $preview['error_count']);
                $this->assertSame(2, $preview['skipped']['invalid_invoice']);
                $this->assertDatabaseCount('invoices', 1);
                $this->assertDatabaseHas('invoices', ['invoice_no' => 'A3']);
                $csv = str_replace(['bad', '2011-12-30'], ['1', '2010-01-01'], $csv);
            }
        }
        $this->assertDatabaseCount('invoice_items', 5);
    }

    public function test_confirm_import_saves_valid_items_skips_duplicates_and_preserves_hidden_products(): void
    {
        $owner = $this->createOwner();

        $brush = Product::create([
            'stock_code' => 'BC-01',
            'name' => 'Bàn chải đánh răng',
            'unit_price' => '20000.00',
            'is_active' => true,
        ]);

        $csv = implode("\n", [
            'InvoiceNo,StockCode,Quantity,InvoiceDate,UnitPrice,CustomerID',
            '536365,bc-01,2,2026-12-01 08:26:00,18000,99999',
            '536365,UNKNOWN-99,1,2026-12-01 08:26:00,15000,99999',
            '536365,bc-01,-1,2026-12-01 08:26:00,18000,99999',
            '536365,C2,1,2026-12-01 08:26:00,1000,99999',
            '536366,bad-qty,0,2026-12-01 08:30:00,1000,99999',
        ]);

        $previewResponse = $this->actingAs($owner)->followingRedirects()->post('/admin/invoices/import/preview', [
            'import_file' => UploadedFile::fake()->createWithContent('sample.csv', $csv),
        ]);
        $token = session('invoice_import_preview.token');
        $this->assertIsString($token);
        $previewResponse->assertOk();

        $confirmResponse = $this->actingAs($owner)->post('/admin/invoices/import/confirm', [
            'token' => $token,
        ]);

        $confirmResponse->assertRedirect(route('admin.invoices.index'));
        $confirmResponse->assertSessionHas('status', 'Đã nhập 1 hóa đơn (2 dòng hàng) vào danh sách hóa đơn.');

        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('invoice_items', 2);
        $page = $this->get('/admin/invoices')->assertOk()->viewData('invoices');
        $this->assertSame(1, $page->total());
        $this->assertEquals(2, $page->first()->items_count);
        $this->assertEquals(3, $page->first()->total_quantity);
        $this->assertEquals(51000, $page->first()->total_amount);

        $brush->update(['is_active' => false]);

        $detail = $this->actingAs($owner)->get('/admin/invoices/536365');
        $detail->assertOk();
        $detail->assertSee('BC-01');
        $detail->assertSee('Bàn chải đánh răng');
        $detail->assertSee('Đã ẩn');
        $detail->assertSee('UNKNOWN-99');
        $detail->assertSee('Chưa có trong danh mục');

        $secondPreview = $this->actingAs($owner)->followingRedirects()->post('/admin/invoices/import/preview', [
            'import_file' => UploadedFile::fake()->createWithContent('sample-repeat.csv', $csv),
        ]);
        $secondPreview->assertViewHas('preview', function (array $preview): bool {
            return $preview['new_invoices_count'] === 0
                && $preview['duplicate_invoices_count'] === 1;
        });
    }

    public function test_preview_and_confirm_xlsx_file_works(): void
    {
        $owner = $this->createOwner();

        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_sales_'.uniqid('', true).'.xlsx';
        $writer = new Writer;
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues(['InvoiceNo', 'StockCode', 'Description', 'Quantity', 'InvoiceDate', 'UnitPrice']));
        $writer->addRow(Row::fromValues(['536400', 'sp-xlsx', 'Sản phẩm XLSX', 3, '2026-12-02 10:15:00', 25000]));
        $writer->addRow(Row::fromValues(['536400', 'AMAZONFEE', 'Phí sàn', 1, '2026-12-02 10:15:00', 5000]));
        $writer->close();

        try {
            $xlsxUpload = new UploadedFile(
                $tmpPath,
                'sales.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $previewResponse = $this->actingAs($owner)->followingRedirects()->post('/admin/invoices/import/preview', [
                'import_file' => $xlsxUpload,
            ]);
            $previewResponse->assertOk();
            $previewResponse->assertViewHas('preview', function (array $preview): bool {
                return $preview['new_invoices_count'] === 1
                    && $preview['valid_rows_count'] === 1
                    && $preview['skipped']['fees'] === 1
                    && $preview['error_count'] === 0;
            });

            $token = session('invoice_import_preview.token');
            $this->actingAs($owner)->post('/admin/invoices/import/confirm', [
                'token' => $token,
            ])->assertRedirect(route('admin.invoices.index'));

            $this->assertDatabaseHas('invoices', ['invoice_no' => '536400']);
            $this->assertDatabaseHas('invoice_items', [
                'stock_code' => 'SP-XLSX',
                'quantity' => 3,
                'unit_price' => '25000.00',
            ]);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_preview_supports_slash_dates_and_rejects_bad_dates_or_reserved_invoice_numbers(): void
    {
        $owner = $this->createOwner();

        $csv = implode("\n", [
            'InvoiceNo,StockCode,Quantity,InvoiceDate,UnitPrice',
            '536500,sp-ok,2,12/1/2010 8:26,15000',
            '536501,sp-bad-date,1,31/02/2026 09:00,15000',
            'INV/01,sp-slash,1,2026-12-01 08:00:00,15000',
            'import,sp-reserved,1,2026-12-01 08:00:00,15000',
        ]);

        $response = $this->actingAs($owner)->followingRedirects()->post('/admin/invoices/import/preview', [
            'import_file' => UploadedFile::fake()->createWithContent('dates.csv', $csv),
        ]);

        $response->assertOk();
        $response->assertViewHas('preview', function (array $preview): bool {
            return $preview['new_invoices_count'] === 1
                && $preview['valid_rows_count'] === 1
                && $preview['error_count'] === 3;
        });
    }

    public function test_sales_history_list_search_pagination_and_replayed_confirm_token(): void
    {
        $owner = $this->createOwner();

        $inv = Invoice::create([
            'invoice_no' => '536700',
            'invoice_date' => '2026-12-05 14:20:00',
        ]);
        $inv->items()->createMany([
            ['stock_code' => 'SP-1', 'quantity' => 2, 'unit_price' => '10000.00'],
            ['stock_code' => 'SP-2', 'quantity' => 1, 'unit_price' => '5000.50'],
        ]);

        $list = $this->actingAs($owner)->get('/admin/invoices?q=5367');
        $list->assertOk();
        $list->assertSee('536700');
        $list->assertSee('25.000,50');

        $this->actingAs($owner)
            ->get('/admin/invoices?page=99')
            ->assertRedirect(route('admin.invoices.index'));

        $this->actingAs($owner)
            ->post('/admin/invoices/import/confirm', ['token' => str_repeat('a', 40)])
            ->assertRedirect(route('admin.invoices.import'))
            ->assertSessionHas('error');
    }

    public function test_preview_rejects_missing_headers_and_empty_files(): void
    {
        $owner = $this->createOwner();

        $missingHeader = UploadedFile::fake()->createWithContent(
            'bad-header.csv',
            "InvoiceNo,StockCode,Quantity\n536365,A1,1\n"
        );

        $this->actingAs($owner)
            ->from(route('admin.invoices.import'))
            ->post(route('admin.invoices.import.preview'), ['import_file' => $missingHeader])
            ->assertRedirect(route('admin.invoices.import'))
            ->assertSessionHasErrors('import_file');

        $headerOnly = UploadedFile::fake()->createWithContent(
            'empty-data.csv',
            "InvoiceNo,StockCode,Quantity,InvoiceDate,UnitPrice\n"
        );

        $this->actingAs($owner)
            ->from(route('admin.invoices.import'))
            ->post(route('admin.invoices.import.preview'), ['import_file' => $headerOnly])
            ->assertRedirect(route('admin.invoices.import'))
            ->assertSessionHasErrors('import_file');
    }

    public function test_preview_and_confirm_support_utf8_bom_and_post_reset(): void
    {
        $owner = $this->createOwner();

        $bomCsv = "\xEF\xBB\xBF"."InvoiceNo,StockCode,Quantity,InvoiceDate,UnitPrice\n"
            ."536900,SP-BOM,3,2026-12-10 09:00:00,12.50\n";

        $file = UploadedFile::fake()->createWithContent('bom.csv', $bomCsv);

        $this->actingAs($owner)
            ->post(route('admin.invoices.import.preview'), ['import_file' => $file])
            ->assertRedirect(route('admin.invoices.import'));

        $this->actingAs($owner)
            ->get(route('admin.invoices.import'))
            ->assertOk()
            ->assertSee('536900');

        $this->actingAs($owner)
            ->post(route('admin.invoices.import.reset'))
            ->assertRedirect(route('admin.invoices.import'));

        $this->assertNull(session('invoice_import_preview'));

        $this->actingAs($owner)
            ->post(route('admin.invoices.import.preview'), [
                'import_file' => UploadedFile::fake()->createWithContent('bom2.csv', $bomCsv),
            ])
            ->assertRedirect(route('admin.invoices.import'));

        $token = session('invoice_import_preview.token');
        $this->assertIsString($token);

        $this->actingAs($owner)
            ->post(route('admin.invoices.import.confirm'), ['token' => $token])
            ->assertRedirect(route('admin.invoices.index'));

        $this->assertDatabaseHas('invoices', ['invoice_no' => '536900']);
    }

    public function test_preview_paginates_more_than_50_error_rows(): void
    {
        $owner = $this->createOwner();

        $lines = ["InvoiceNo,StockCode,Quantity,InvoiceDate,UnitPrice"];
        for ($i = 1; $i <= 55; $i++) {
            $lines[] = "537{$i},SP-ERR-{$i},1,2026-12-10 09:00:00,0";
        }

        $file = UploadedFile::fake()->createWithContent('many-errors.csv', implode("\n", $lines)."\n");

        $this->actingAs($owner)
            ->post(route('admin.invoices.import.preview'), ['import_file' => $file])
            ->assertRedirect(route('admin.invoices.import'));

        $this->actingAs($owner)
            ->get(route('admin.invoices.import', ['tab' => 'errors', 'error_page' => 2]))
            ->assertOk()
            ->assertSee('SP-ERR-55')
            ->assertDontSee('SP-ERR-1');
    }

    public function test_confirm_all_duplicates_and_busy_lock_and_too_large_query(): void
    {
        $owner = $this->createOwner();
        Invoice::create(['invoice_no' => '538001', 'invoice_date' => '2026-12-10 08:00:00']);

        $csv = "InvoiceNo,StockCode,Quantity,InvoiceDate,UnitPrice\n"
            ."538001,SP-1,2,2026-12-10 08:00:00,10.00\n";

        $this->actingAs($owner)
            ->post(route('admin.invoices.import.preview'), [
                'import_file' => UploadedFile::fake()->createWithContent('dup.csv', $csv),
            ])
            ->assertRedirect(route('admin.invoices.import'));

        $token = session('invoice_import_preview.token');
        $this->assertIsString($token);

        $lock = Cache::lock('invoice-import:global', 60);
        $this->assertTrue($lock->get());

        try {
            $this->actingAs($owner)
                ->post(route('admin.invoices.import.confirm'), ['token' => $token])
                ->assertRedirect(route('admin.invoices.index'))
                ->assertSessionHas('status', 'Yêu cầu nhập tệp đang được xử lý.');
        } finally {
            $lock->release();
        }

        $this->actingAs($owner)
            ->post(route('admin.invoices.import.confirm'), ['token' => $token])
            ->assertRedirect(route('admin.invoices.index'))
            ->assertSessionHas('status', 'Không có hóa đơn mới nào được nhập (đã bỏ qua 1 hóa đơn trùng).');

        $this->actingAs($owner)
            ->get(route('admin.invoices.import', ['upload_error' => 'too_large']))
            ->assertRedirect(route('admin.invoices.import'))
            ->assertSessionHas('error');
    }

    public function test_admin_invoices_filters_and_sorts_across_all_columns(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        $invA = Invoice::create(['invoice_no' => 'HD-A001', 'invoice_date' => '2026-12-01 10:00:00']);
        $invA->items()->create(['stock_code' => 'SP1', 'description' => 'Item 1', 'quantity' => 2, 'unit_price' => 5]);

        $invB = Invoice::create(['invoice_no' => 'HD-B002', 'invoice_date' => '2026-12-05 12:00:00']);
        $invB->items()->create(['stock_code' => 'SP1', 'description' => 'Item 1', 'quantity' => 3, 'unit_price' => 10]);
        $invB->items()->create(['stock_code' => 'SP2', 'description' => 'Item 2', 'quantity' => 2, 'unit_price' => 15]);

        $invC = Invoice::create(['invoice_no' => 'HD-C003', 'invoice_date' => '2026-12-10 15:00:00']);
        $invC->items()->create(['stock_code' => 'SP1', 'description' => 'Item 1', 'quantity' => 10, 'unit_price' => 20]);
        $invC->items()->create(['stock_code' => 'SP2', 'description' => 'Item 2', 'quantity' => 1, 'unit_price' => 10]);
        $invC->items()->create(['stock_code' => 'SP3', 'description' => 'Item 3', 'quantity' => 1, 'unit_price' => 10]);

        $this->actingAs($owner);

        $this->get(route('admin.invoices.index'))
            ->assertOk()
            ->assertSee('data-products-panel', false)
            ->assertSee('data-server-date-range="date"', false)
            ->assertSee('data-server-range="lines"', false)
            ->assertSee('data-server-range="qty"', false)
            ->assertSee('data-server-range="total"', false)
            ->assertSee('data-range-unit=" GBP"', false)
            ->assertSee('data-range-unit=""', false);

        $this->get(route('admin.invoices.index', ['code' => 'B002']))
            ->assertOk()
            ->assertSee('HD-B002')
            ->assertDontSee('HD-A001')
            ->assertDontSee('HD-C003');

        $this->get(route('admin.invoices.index', ['date_from' => '2026-12-04', 'date_to' => '2026-12-06']))
            ->assertOk()
            ->assertSee('HD-B002')
            ->assertDontSee('HD-A001')
            ->assertDontSee('HD-C003');

        $this->get(route('admin.invoices.index', ['lines_min' => 2, 'lines_max' => 2]))
            ->assertOk()
            ->assertSee('HD-B002')
            ->assertDontSee('HD-A001')
            ->assertDontSee('HD-C003');

        $this->get(route('admin.invoices.index', ['qty_min' => 4, 'qty_max' => 10]))
            ->assertOk()
            ->assertSee('HD-B002')
            ->assertDontSee('HD-A001')
            ->assertDontSee('HD-C003');

        $this->get(route('admin.invoices.index', ['total_min' => 50, 'total_max' => 100]))
            ->assertOk()
            ->assertSee('HD-B002')
            ->assertDontSee('HD-A001')
            ->assertDontSee('HD-C003');

        foreach (['code', 'date', 'lines', 'qty', 'total'] as $sort) {
            $this->get(route('admin.invoices.index', ['sort' => $sort, 'dir' => 'asc']))
                ->assertOk()
                ->assertSeeInOrder(['HD-A001', 'HD-B002', 'HD-C003']);
            $this->get(route('admin.invoices.index', ['sort' => $sort, 'dir' => 'desc']))
                ->assertOk()
                ->assertSeeInOrder(['HD-C003', 'HD-B002', 'HD-A001']);
        }
    }
}
