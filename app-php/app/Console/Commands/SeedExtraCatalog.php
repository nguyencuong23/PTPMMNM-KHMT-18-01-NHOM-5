<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Services\AdminCounts;
use App\Services\CloudinaryUploader;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class SeedExtraCatalog extends Command implements PromptsForMissingInput
{
    protected $signature = 'catalog:seed-extra
        {username : Username của chủ cửa hàng}
        {--mode=upsert : upsert để thêm mới và cập nhật danh mục/sản phẩm mở rộng, append để chỉ thêm mã chưa có}
        {--stock=random : Tồn kho mẫu (15-80) cho SKU mới, hoặc nhập số nguyên cố định}
        {--upload-images : Tải ảnh lên Cloudinary vào category_images và product_images}';

    protected $description = 'Thêm danh mục và sản phẩm mở rộng ngoài hóa đơn kèm SKU, tồn kho và ảnh';

    protected function promptForMissingArgumentsUsing(): array
    {
        return ['username' => 'Nhập username của chủ cửa hàng'];
    }

    public function handle(CloudinaryUploader $uploader): int
    {
        $username = trim($this->argument('username'));
        $mode = $this->option('mode');
        if (! in_array($mode, ['upsert', 'append'], true)) {
            $this->error('Chế độ phải là upsert hoặc append.');

            return self::FAILURE;
        }

        $stock = $this->option('stock');
        if ($stock !== 'random' && (! is_string($stock) || ! ctype_digit($stock) || (int) $stock > 2147483647)) {
            $this->error('Dùng --stock=random hoặc nhập số nguyên từ 0 đến 2147483647.');

            return self::FAILURE;
        }

        $upsert = $mode === 'upsert';
        $uploadImages = (bool) $this->option('upload-images');

        try {
            $owner = User::where('username', $username)->first();
            if (! $owner?->is_owner) {
                $this->error('Username không tồn tại hoặc tài khoản không có quyền chủ cửa hàng.');

                return self::FAILURE;
            }

            $data = $this->loadCatalog(database_path('data/extra_catalog.json'));

            $existingCatsByCode = [];
            $existingCatsByName = [];
            foreach (Category::all() as $category) {
                $existingCatsByCode[strtoupper((string) $category->code)] = $category;
                $existingCatsByName[mb_strtolower((string) $category->name, 'UTF-8')] = $category;
            }

            $existingProducts = [];
            foreach (Product::all() as $product) {
                $existingProducts[strtoupper((string) $product->stock_code)] = $product;
            }

            $uploadedCount = 0;
            $uploadWarnings = 0;

            $categoryImages = [];
            foreach ($data['categories'] as $entry) {
                $codeKey = strtoupper($entry['code']);
                $nameKey = mb_strtolower($entry['name'], 'UTF-8');
                $existing = $existingCatsByCode[$codeKey] ?? $existingCatsByName[$nameKey] ?? null;
                $resolved = $this->resolveImageUrl(
                    $uploader,
                    $entry['image_url'],
                    $existing?->image_url,
                    'category_images',
                    $codeKey,
                    $uploadImages && ($upsert || $existing === null),
                    $uploadedCount,
                    $uploadWarnings
                );
                $categoryImages[$codeKey] = $resolved;
            }

            $productImages = [];
            foreach ($data['products'] as $entry) {
                $codeKey = strtoupper($entry['stock_code']);
                $existing = $existingProducts[$codeKey] ?? null;
                $resolved = $this->resolveImageUrl(
                    $uploader,
                    $entry['image_url'],
                    $existing?->image_url,
                    'product_images',
                    $codeKey,
                    $uploadImages && ($upsert || $existing === null),
                    $uploadedCount,
                    $uploadWarnings
                );
                $productImages[$codeKey] = $resolved;
            }

            $stats = DB::transaction(function () use (
                $data,
                $owner,
                $upsert,
                $stock,
                $categoryImages,
                $productImages
            ): array {
                $now = now();
                $catsAdded = 0;
                $catsUpdated = 0;
                $prodsAdded = 0;
                $prodsUpdated = 0;
                $prodsSkipped = 0;
                $skusCreated = 0;

                $catsByCode = [];
                $catsByName = [];
                foreach (Category::all() as $cat) {
                    $catsByCode[strtoupper((string) $cat->code)] = $cat;
                    $catsByName[mb_strtolower((string) $cat->name, 'UTF-8')] = $cat;
                }

                $categoryIds = [];
                foreach ($data['categories'] as $entry) {
                    $codeKey = strtoupper($entry['code']);
                    $nameKey = mb_strtolower($entry['name'], 'UTF-8');
                    $existing = $catsByCode[$codeKey] ?? $catsByName[$nameKey] ?? null;
                    $imageUrl = $categoryImages[$codeKey];

                    if ($existing === null) {
                        $cat = Category::create([
                            'code' => $codeKey,
                            'name' => $entry['name'],
                            'slug' => Category::uniqueSlug($entry['name']),
                            'image_url' => $imageUrl,
                        ]);
                        $catsByCode[$codeKey] = $cat;
                        $catsByName[$nameKey] = $cat;
                        $categoryIds[$codeKey] = (int) $cat->id;
                        $catsAdded++;
                    } else {
                        if ($upsert) {
                            $dirty = false;
                            if ($existing->name !== $entry['name']) {
                                $existing->name = $entry['name'];
                                $dirty = true;
                            }
                            if ($existing->image_url !== $imageUrl) {
                                $existing->image_url = $imageUrl;
                                $dirty = true;
                            }
                            if ($dirty) {
                                $existing->save();
                                $catsByName[$nameKey] = $existing;
                                $catsUpdated++;
                            }
                        }
                        $categoryIds[$codeKey] = (int) $existing->id;
                    }
                }

                $existingProducts = [];
                foreach (Product::all(['id', 'stock_code']) as $product) {
                    $existingProducts[strtoupper((string) $product->stock_code)] = [
                        'id' => (int) $product->id,
                        'stock_code' => (string) $product->stock_code,
                    ];
                }

                foreach ($data['products'] as $entry) {
                    $codeKey = strtoupper($entry['stock_code']);
                    $catKey = strtoupper($entry['category_code']);
                    if (! isset($categoryIds[$catKey])) {
                        throw new RuntimeException("Không tìm thấy danh mục {$catKey} cho sản phẩm {$codeKey}.");
                    }

                    $price = number_format((float) $entry['unit_price'], 2, '.', '');
                    $imageUrl = $productImages[$codeKey];
                    $existing = $existingProducts[$codeKey] ?? null;

                    if ($existing === null) {
                        $productId = (int) DB::table('products')->insertGetId([
                            'stock_code' => $codeKey,
                            'name' => $entry['name'],
                            'category_id' => $categoryIds[$catKey],
                            'image_url' => $imageUrl,
                            'unit_price' => $price,
                            'is_active' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                        $existingProducts[$codeKey] = ['id' => $productId, 'stock_code' => $codeKey];
                        $prodsAdded++;
                        $this->syncProductSkus($productId, $codeKey, $price, $entry, $owner, $stock, $now, $skusCreated);
                    } elseif (! $upsert) {
                        $prodsSkipped++;
                    } else {
                        $productId = $existing['id'];
                        DB::table('products')->where('id', $productId)->update([
                            'name' => $entry['name'],
                            'category_id' => $categoryIds[$catKey],
                            'image_url' => $imageUrl,
                            'unit_price' => $price,
                            'is_active' => true,
                            'updated_at' => $now,
                        ]);
                        $prodsUpdated++;

                        $this->syncProductSkus($productId, $existing['stock_code'], $price, $entry, $owner, $stock, $now, $skusCreated);
                    }
                }

                AdminCounts::invalidate(Category::class);
                AdminCounts::invalidate(Product::class);
                AdminCounts::invalidate(Sku::class);

                return compact('catsAdded', 'catsUpdated', 'prodsAdded', 'prodsUpdated', 'prodsSkipped', 'skusCreated');
            }, 3);
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Không thể nạp danh mục mở rộng. '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Danh mục: thêm %d, cập nhật %d. Sản phẩm: thêm %d, cập nhật %d, bỏ qua %d. SKU tạo mới: %d. Ảnh upload Cloudinary: %d%s.',
            $stats['catsAdded'],
            $stats['catsUpdated'],
            $stats['prodsAdded'],
            $stats['prodsUpdated'],
            $stats['prodsSkipped'],
            $stats['skusCreated'],
            $uploadedCount,
            $uploadWarnings > 0 ? " ({$uploadWarnings} lỗi, giữ URL nguồn)" : ''
        ));

        return self::SUCCESS;
    }

    private function syncProductSkus(
        int $productId,
        string $codeKey,
        string $defaultPrice,
        array $entry,
        User $owner,
        string $stock,
        $now,
        int &$skusCreated
    ): void {
        if (! empty($entry['skus'])) {
            $skuSpecs = array_map(static fn (array $sku): array => [
                'code' => strtoupper(trim($sku['code'])),
                'label' => isset($sku['label']) ? trim($sku['label']) : null,
                'unit' => isset($sku['unit']) ? trim($sku['unit']) : null,
                'attributes_json' => ! empty($sku['attributes'])
                    ? json_encode($sku['attributes'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                    : null,
                'unit_price' => number_format((float) $sku['unit_price'], 2, '.', ''),
                'is_primary' => (bool) ($sku['is_primary'] ?? false),
            ], $entry['skus']);
        } else {
            $skuSpecs = [[
                'code' => $codeKey,
                'label' => null,
                'unit' => null,
                'attributes_json' => null,
                'unit_price' => $defaultPrice,
                'is_primary' => true,
            ]];
        }

        foreach ($skuSpecs as $spec) {
            $existingSku = null;
            if ($spec['is_primary']) {
                $existingSku = DB::table('skus')
                    ->where('product_id', $productId)
                    ->where('is_primary', true)
                    ->first(['id', 'stock']);
            }
            if ($existingSku === null) {
                $existingSku = DB::table('skus')
                    ->where('product_id', $productId)
                    ->where('code', $spec['code'])
                    ->first(['id', 'stock']);
            }

            $meta = [
                'label' => $spec['label'],
                'unit' => $spec['unit'],
                'attributes_json' => $spec['attributes_json'],
                'unit_price' => $spec['unit_price'],
                'is_active' => true,
                'updated_at' => $now,
            ];

            if ($existingSku === null) {
                $qty = $stock === 'random' ? random_int(15, 80) : (int) $stock;
                $skuId = (int) DB::table('skus')->insertGetId($meta + [
                    'product_id' => $productId,
                    'code' => $spec['code'],
                    'stock' => $qty,
                    'stock_is_demo' => false,
                    'is_primary' => $spec['is_primary'],
                    'created_at' => $now,
                ]);
                DB::table('stock_movements')->insert([
                    'sku_id' => $skuId,
                    'user_id' => $owner->id,
                    'reason' => 'Danh mục mở rộng',
                    'stock_before' => null,
                    'stock_after' => $qty,
                    'delta' => $qty,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $skusCreated++;
            } elseif ($existingSku->stock === null) {
                $qty = $stock === 'random' ? random_int(15, 80) : (int) $stock;
                DB::table('skus')->where('id', $existingSku->id)->update($meta + [
                    'stock' => $qty,
                    'stock_is_demo' => false,
                ]);
                DB::table('stock_movements')->insert([
                    'sku_id' => $existingSku->id,
                    'user_id' => $owner->id,
                    'reason' => 'Danh mục mở rộng',
                    'stock_before' => null,
                    'stock_after' => $qty,
                    'delta' => $qty,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('skus')->where('id', $existingSku->id)->update($meta);
            }
        }
    }

    private function resolveImageUrl(
        CloudinaryUploader $uploader,
        string $sourceUrl,
        ?string $existingUrl,
        string $subFolder,
        string $label,
        bool $shouldUpload,
        int &$uploadedCount,
        int &$uploadWarnings
    ): string {
        if ($uploader->isCloudinaryUrl($existingUrl)) {
            return (string) $existingUrl;
        }

        if (! $shouldUpload) {
            return $sourceUrl;
        }

        try {
            $url = $uploader->uploadFromUrl($sourceUrl, $subFolder);
            $uploadedCount++;

            return $url;
        } catch (ValidationException $exception) {
            $uploadWarnings++;
            $msg = collect($exception->errors())->flatten()->first() ?? 'Lỗi tải ảnh lên Cloudinary.';
            $this->warn("[{$label}] Không upload được ảnh: {$msg} — giữ URL nguồn.");

            return $sourceUrl;
        }
    }

    /**
     * @return array{categories: list<array{code: string, name: string, image_url: string}>, products: list<array{stock_code: string, name: string, category_code: string, unit_price: int|float, image_url: string}>}
     */
    private function loadCatalog(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('Không tìm thấy tệp extra_catalog.json.');
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded) || ! is_array($decoded['categories'] ?? null) || ! is_array($decoded['products'] ?? null)) {
            throw new RuntimeException('Cấu trúc tệp extra_catalog.json không hợp lệ.');
        }

        foreach ($decoded['categories'] as $entry) {
            if (! is_array($entry)
                || ! is_string($entry['code'] ?? null) || trim($entry['code']) === ''
                || ! is_string($entry['name'] ?? null) || trim($entry['name']) === ''
                || ! is_string($entry['image_url'] ?? null) || trim($entry['image_url']) === '') {
                throw new RuntimeException('Mục danh mục trong extra_catalog.json thiếu code, name hoặc image_url.');
            }
        }

        foreach ($decoded['products'] as $entry) {
            if (! is_array($entry)
                || ! is_string($entry['stock_code'] ?? null) || trim($entry['stock_code']) === ''
                || ! is_string($entry['name'] ?? null) || trim($entry['name']) === ''
                || ! is_string($entry['category_code'] ?? null) || trim($entry['category_code']) === ''
                || ! is_numeric($entry['unit_price'] ?? null) || (float) $entry['unit_price'] <= 0
                || ! is_string($entry['image_url'] ?? null) || trim($entry['image_url']) === '') {
                throw new RuntimeException('Mục sản phẩm trong extra_catalog.json thiếu trường bắt buộc hoặc giá không hợp lệ.');
            }

            if (array_key_exists('skus', $entry)) {
                if (! is_array($entry['skus']) || empty($entry['skus'])) {
                    throw new RuntimeException("Danh sách skus của sản phẩm {$entry['stock_code']} phải là mảng không rỗng.");
                }
                $primaryCount = 0;
                foreach ($entry['skus'] as $sku) {
                    if (! is_array($sku)
                        || ! is_string($sku['code'] ?? null) || trim($sku['code']) === ''
                        || ! is_numeric($sku['unit_price'] ?? null) || (float) $sku['unit_price'] <= 0
                        || (array_key_exists('label', $sku) && ! is_string($sku['label']))
                        || (array_key_exists('unit', $sku) && ! is_string($sku['unit']))
                        || (array_key_exists('attributes', $sku) && ! is_array($sku['attributes']))
                        || (array_key_exists('is_primary', $sku) && ! is_bool($sku['is_primary']))) {
                        throw new RuntimeException("Mục SKU của sản phẩm {$entry['stock_code']} trong extra_catalog.json không hợp lệ.");
                    }
                    if (($sku['is_primary'] ?? false) === true) {
                        $primaryCount++;
                    }
                }
                if ($primaryCount !== 1) {
                    throw new RuntimeException("Sản phẩm {$entry['stock_code']} trong extra_catalog.json phải có đúng 1 SKU chính (is_primary: true).");
                }
            }
        }

        return $decoded;
    }
}
