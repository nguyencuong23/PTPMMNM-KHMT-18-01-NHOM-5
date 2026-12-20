<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\User;
use App\Services\SalesCsvImportService;
use DateTimeInterface;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;
use Throwable;

class ImportOnlineRetailProducts extends Command implements PromptsForMissingInput
{
    protected $signature = 'products:import-online-retail
        {username : Username của chủ cửa hàng}
        {--mode=append : append để thêm mã mới, overwrite để cập nhật cả mã trùng}
        {--stock=random : Mặc định sinh tồn mẫu từ 10 đến 100 cho từng mã, hoặc nhập số cố định}';

    protected $description = 'Nhập sản phẩm từ dataset Online Retail vào danh mục cửa hàng';

    private const GBP_TO_VND_RATE = 32000;

    protected function promptForMissingArgumentsUsing(): array
    {
        return ['username' => 'Nhập username của chủ cửa hàng'];
    }

    public function handle(): int
    {
        $username = trim($this->argument('username'));
        $mode = $this->option('mode');
        if (! in_array($mode, ['append', 'overwrite'], true)) {
            $this->error('Chế độ nhập phải là append hoặc overwrite.');

            return self::FAILURE;
        }

        $overwrite = $mode === 'overwrite';
        $stock = $this->option('stock');
        if ($stock !== 'random' && (! is_string($stock) || ! ctype_digit($stock) || $stock > 4294967295)) {
            $this->error('Dùng --stock=random hoặc nhập số nguyên từ 0 đến 4294967295.');

            return self::FAILURE;
        }

        try {
            $owner = User::where('username', $username)->first();
            if (! $owner?->is_owner) {
                $this->error('Username không tồn tại hoặc tài khoản không có quyền chủ cửa hàng.');

                return self::FAILURE;
            }

            $this->info('Đang đọc Online Retail.xlsx...');
            $products = $this->readProducts(dirname(base_path()).'/dataset/Online Retail.xlsx');
            if ($products === []) {
                $this->error('Tệp Excel không có sản phẩm hợp lệ.');

                return self::FAILURE;
            }

            $inserted = DB::transaction(function () use ($products, $overwrite, $stock): int {
                $existingCodes = array_fill_keys(Product::pluck('stock_code')->all(), true);
                $newProducts = array_diff_key($products, $existingCodes);
                $productsToWrite = $overwrite ? $products : $newProducts;
                $timestamp = now();

                foreach (array_chunk($productsToWrite, 150) as $batch) {
                    $records = array_map(fn (array $product): array => $product + [
                        'is_active' => true,
                        'stock_quantity' => $stock === 'random' ? random_int(10, 100) : (int) $stock,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ], $batch);
                    if ($overwrite) {
                        Product::upsert($records, ['stock_code'], ['name', 'unit_price', 'stock_quantity', 'updated_at']);
                    } else {
                        Product::insert($records);
                    }
                }

                return count($newProducts);
            }, 3);
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Không thể nhập sản phẩm. Kiểm tra tệp Excel và kết nối cơ sở dữ liệu, rồi thử lại.');

            return self::FAILURE;
        }

        $matched = count($products) - $inserted;
        $result = $overwrite ? "cập nhật {$matched} mã đã có" : "bỏ qua {$matched} mã đã có";
        $this->info("Đã thêm {$inserted} sản phẩm, {$result}. Đơn giá quy đổi sang VNĐ (1 GBP ≈ 32.000 VNĐ).");

        return self::SUCCESS;
    }

    private function readProducts(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);
        $products = [];
        $dates = [];

        try {
            $sheets = $reader->getSheetIterator();
            $sheets->rewind();

            foreach ($sheets->current()->getRowIterator() as $rowNumber => $row) {
                $cells = array_slice($row->toArray(), 0, 6);
                if ($rowNumber === 1) {
                    if ($cells !== ['InvoiceNo', 'StockCode', 'Description', 'Quantity', 'InvoiceDate', 'UnitPrice']) {
                        throw new RuntimeException('Các cột trong tệp Excel không đúng định dạng Online Retail.');
                    }

                    continue;
                }

                [$invoice, $code, $name, $quantity, $date, $price] = array_pad($cells, 6, null);
                $code = is_scalar($code) ? strtoupper(trim((string) $code)) : '';
                $name = is_string($name) ? trim($name) : '';

                if (! is_scalar($invoice) || str_starts_with(strtoupper((string) $invoice), 'C')
                    || ! is_numeric($quantity) || $quantity <= 0
                    || in_array($code, SalesCsvImportService::FEE_CODES, true)
                    || ! preg_match('/\A[A-Za-z0-9_-]{1,32}\z/', $code)
                    || $name === '' || mb_strlen($name) > 255
                    || ! is_numeric($price) || $price <= 0 || $price > 9999999999.99
                    || abs(round((float) $price, 2) - (float) $price) > 1e-9
                    || ! $date instanceof DateTimeInterface || ($dates[$code] ?? $date) > $date) {
                    continue;
                }

                $vndPrice = min(9999999999, max(1000, (int) (round(((float) $price * self::GBP_TO_VND_RATE) / 1000) * 1000)));

                $dates[$code] = $date;
                $products[$code] = [
                    'stock_code' => $code,
                    'name' => $name,
                    'unit_price' => number_format($vndPrice, 2, '.', ''),
                ];
            }
        } finally {
            $reader->close();
        }

        return $products;
    }
}
