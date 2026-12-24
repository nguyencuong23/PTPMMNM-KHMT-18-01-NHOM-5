<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Services\AdminCounts;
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
        {--stock=random : Mặc định sinh tồn mẫu từ 10 đến 100 cho từng mã mới, hoặc nhập số cố định}';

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
        if ($stock !== 'random' && (! is_string($stock) || ! ctype_digit($stock) || $stock > 2147483647)) {
            $this->error('Dùng --stock=random hoặc nhập số nguyên từ 0 đến 2147483647.');

            return self::FAILURE;
        }

        try {
            $owner = User::where('username', $username)->first();
            if (! $owner?->is_owner) {
                $this->error('Username không tồn tại hoặc tài khoản không có quyền chủ cửa hàng.');

                return self::FAILURE;
            }

            $this->info('Đang đọc Online Retail VI.xlsx...');
            $products = $this->readProducts(dirname(base_path()).'/dataset/Online Retail VI.xlsx');
            if ($products === []) {
                $this->error('Tệp Excel không có sản phẩm hợp lệ.');

                return self::FAILURE;
            }

            $this->info(sprintf('Đã đọc xong %d sản phẩm. Đang ghi vào cơ sở dữ liệu...', count($products)));

            $inserted = DB::transaction(function () use ($products, $overwrite, $stock, $owner): int {
                $existing = [];
                $existingCodes = [];
                foreach (Product::pluck('id', 'stock_code') as $code => $id) {
                    $upper = strtoupper((string) $code);
                    $existing[$upper] = (int) $id;
                    $existingCodes[$upper] = (string) $code;
                }
                $newProducts = array_diff_key($products, $existing);
                $productsToWrite = $overwrite ? $products : $newProducts;
                if ($productsToWrite === []) {
                    return 0;
                }

                $now = now();
                $categoryMap = [];
                foreach (Category::pluck('id', 'name') as $catName => $catId) {
                    $categoryMap[mb_strtolower((string) $catName, 'UTF-8')] = (int) $catId;
                }
                foreach ($productsToWrite as $record) {
                    $catName = $record['category'];
                    if ($catName === null) {
                        continue;
                    }
                    $key = mb_strtolower($catName, 'UTF-8');
                    if (! isset($categoryMap[$key])) {
                        $category = Category::create([
                            'name' => $catName,
                            'slug' => Category::uniqueSlug($catName),
                        ]);
                        $categoryMap[$key] = (int) $category->id;
                    }
                }

                $productRows = array_map(static fn (array $record): array => [
                    'stock_code' => $existingCodes[$record['stock_code']] ?? $record['stock_code'],
                    'name' => $record['name'],
                    'category_id' => $record['category'] !== null ? $categoryMap[mb_strtolower($record['category'], 'UTF-8')] : null,
                    'unit_price' => $record['unit_price'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], array_values($productsToWrite));

                foreach (array_chunk($productRows, 500) as $chunk) {
                    Product::upsert($chunk, ['stock_code'], ['name', 'category_id', 'unit_price', 'updated_at']);
                }

                if ($newProducts !== []) {
                    $newCodes = array_values(array_map(static fn (array $record): string => $record['stock_code'], $newProducts));
                    $newIds = [];
                    foreach (array_chunk($newCodes, 500) as $codeChunk) {
                        foreach (Product::whereIn('stock_code', $codeChunk)->pluck('id', 'stock_code') as $code => $id) {
                            $newIds[(string) $code] = (int) $id;
                        }
                    }

                    $skuRows = [];
                    foreach ($newProducts as $record) {
                        $skuRows[] = [
                            'product_id' => $newIds[$record['stock_code']],
                            'code' => $record['stock_code'],
                            'unit_price' => $record['unit_price'],
                            'stock' => $stock === 'random' ? random_int(10, 100) : (int) $stock,
                            'stock_is_demo' => false,
                            'is_active' => true,
                            'is_primary' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    foreach (array_chunk($skuRows, 500) as $chunk) {
                        DB::table('skus')->insert($chunk);
                    }

                    $movementRows = [];
                    foreach (array_chunk(array_values($newIds), 500) as $idChunk) {
                        $insertedSkus = DB::table('skus')
                            ->whereIn('product_id', $idChunk)
                            ->where('is_primary', true)
                            ->get(['id', 'stock']);

                        foreach ($insertedSkus as $sku) {
                            $qty = (int) $sku->stock;
                            $movementRows[] = [
                                'sku_id' => $sku->id,
                                'user_id' => $owner->id,
                                'reason' => 'Online Retail',
                                'stock_before' => null,
                                'stock_after' => $qty,
                                'delta' => $qty,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }

                    foreach (array_chunk($movementRows, 500) as $chunk) {
                        DB::table('stock_movements')->insert($chunk);
                    }
                }

                if ($overwrite) {
                    $existingIds = array_values(array_intersect_key($existing, $products));
                    foreach (array_chunk($existingIds, 500) as $idChunk) {
                        DB::table('skus')
                            ->whereIn('product_id', $idChunk)
                            ->where('is_primary', true)
                            ->update([
                                'unit_price' => DB::raw('(SELECT unit_price FROM products WHERE products.id = skus.product_id)'),
                                'updated_at' => $now,
                            ]);
                    }
                }

                AdminCounts::invalidate(Category::class);
                AdminCounts::invalidate(Product::class);
                AdminCounts::invalidate(Sku::class);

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
                $cells = array_slice($row->toArray(), 0, 9);
                if ($rowNumber === 1) {
                    if ($cells !== ['InvoiceNo', 'StockCode', 'Description', 'Quantity', 'InvoiceDate', 'UnitPrice', 'Country', 'NameVI', 'Category']) {
                        throw new RuntimeException('Các cột trong tệp Excel không đúng định dạng Online Retail VI.');
                    }

                    continue;
                }

                [$invoice, $code, $description, $quantity, $date, $price, $country, $nameVi, $category] = array_pad($cells, 9, null);
                $code = is_scalar($code) ? strtoupper(trim((string) $code)) : '';
                $nameVi = is_string($nameVi) ? trim($nameVi) : '';
                $description = is_string($description) ? trim($description) : '';
                $name = $nameVi !== '' ? $nameVi : $description;
                $category = is_string($category) ? trim($category) : '';
                $category = $category !== '' ? mb_substr($category, 0, 100) : null;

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
                    'category' => $category,
                    'unit_price' => number_format($vndPrice, 2, '.', ''),
                ];
            }
        } finally {
            $reader->close();
        }

        return $products;
    }
}
