<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeedExtraCatalogCommandTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(): User
    {
        return User::factory()->create([
            'username' => 'owner_extra',
            'is_owner' => true,
        ]);
    }

    public function test_seeds_categories_products_skus_and_stock_movements(): void
    {
        $owner = $this->createOwner();

        $this->artisan('catalog:seed-extra', ['username' => $owner->username, '--stock' => '25'])
            ->assertExitCode(0);

        $this->assertSame(5, Category::count());
        $this->assertSame(50, Product::count());
        $this->assertSame(50, Sku::where('is_primary', true)->count());
        $this->assertSame(66, Sku::count());
        $this->assertSame(66, DB::table('stock_movements')->where('reason', 'Danh mục mở rộng')->count());

        $this->assertSame(0, Product::whereDoesntHave('skus', fn ($q) => $q->where('is_primary', true))->count());
        $this->assertSame(0, Sku::where('stock', '!=', 25)->count());

        $product = Product::where('stock_code', 'EX1201')->firstOrFail();
        $sku = $product->skus()->where('is_primary', true)->firstOrFail();
        $this->assertSame('DM12', $product->category->code);
        $this->assertSame((string) $product->unit_price, (string) $sku->unit_price);
        $this->assertNotEmpty($product->image_url);
        $this->assertNotEmpty($product->category->image_url);

        $coffee = Product::where('stock_code', 'EX1605')->firstOrFail();
        $this->assertSame(3, $coffee->skus()->count());
        $this->assertSame(
            ['Nguyên hạt', 'Xay pha phin', 'Xay pha máy'],
            $coffee->skus()->orderBy('id')->pluck('label')->all()
        );
        $this->assertSame(
            ['Độ xay' => 'Xay pha phin', 'Khối lượng' => '250g'],
            $coffee->skus()->where('code', 'EX1605-PHIN')->firstOrFail()->attributes_json
        );

        $keyboard = Product::where('stock_code', 'EX1202')->firstOrFail();
        $this->assertSame(2, $keyboard->skus()->count());
        $this->assertSame('890000.00', (string) $keyboard->skus()->where('code', 'EX1202')->value('unit_price'));
        $this->assertSame('910000.00', (string) $keyboard->skus()->where('code', 'EX1202-BROWN')->value('unit_price'));

        $this->assertSame(1, Product::where('stock_code', 'EX1205')->firstOrFail()->skus()->count());
    }

    public function test_upsert_is_idempotent_and_preserves_existing_sku_stock(): void
    {
        $owner = $this->createOwner();

        $this->artisan('catalog:seed-extra', ['username' => $owner->username, '--stock' => '20'])
            ->assertExitCode(0);

        $product = Product::where('stock_code', 'EX1201')->firstOrFail();
        $product->update(['name' => 'Tên cũ', 'unit_price' => 111000]);
        $product->skus()->where('is_primary', true)->update(['stock' => 7, 'unit_price' => 111000]);
        $product->skus()->where('code', 'EX1201-TRANG')->update(['stock' => 9, 'unit_price' => 111000]);

        $this->artisan('catalog:seed-extra', ['username' => $owner->username, '--mode' => 'upsert', '--stock' => '50'])
            ->assertExitCode(0);

        $this->assertSame(5, Category::count());
        $this->assertSame(50, Product::count());
        $this->assertSame(66, Sku::count());
        $this->assertSame(66, DB::table('stock_movements')->where('reason', 'Danh mục mở rộng')->count());

        $product->refresh();
        $sku = $product->skus()->where('is_primary', true)->firstOrFail();
        $whiteSku = $product->skus()->where('code', 'EX1201-TRANG')->firstOrFail();
        $this->assertSame('Chuột không dây công thái học', $product->name);
        $this->assertSame('290000.00', (string) $product->unit_price);
        $this->assertSame('290000.00', (string) $sku->unit_price);
        $this->assertSame(7, $sku->stock);
        $this->assertSame('290000.00', (string) $whiteSku->unit_price);
        $this->assertSame(9, $whiteSku->stock);
    }

    public function test_append_mode_skips_existing_records(): void
    {
        $owner = $this->createOwner();

        $this->artisan('catalog:seed-extra', ['username' => $owner->username, '--stock' => '15'])
            ->assertExitCode(0);

        $product = Product::where('stock_code', 'EX1301')->firstOrFail();
        $product->update(['name' => 'Giữ nguyên tên cũ', 'unit_price' => 123000]);

        $this->artisan('catalog:seed-extra', ['username' => $owner->username, '--mode' => 'append', '--stock' => '99'])
            ->assertExitCode(0);

        $product->refresh();
        $this->assertSame('Giữ nguyên tên cũ', $product->name);
        $this->assertSame('123000.00', (string) $product->unit_price);
        $this->assertSame(50, Product::count());
    }

    public function test_upload_images_sends_to_expected_cloudinary_folders_and_skips_existing(): void
    {
        config()->set('services.cloudinary', [
            'cloud_name' => 'demo-cloud',
            'api_key' => 'key-123',
            'api_secret' => 'secret-456',
            'folder' => 'CCTV_Shopping',
        ]);

        $counter = 0;
        Http::fake(function () use (&$counter) {
            $counter++;

            return Http::response([
                'secure_url' => "https://res.cloudinary.com/demo-cloud/image/upload/v1/item-{$counter}.jpg",
            ], 200);
        });

        $owner = $this->createOwner();

        $this->artisan('catalog:seed-extra', [
            'username' => $owner->username,
            '--stock' => '10',
            '--upload-images' => true,
        ])->assertExitCode(0);

        $this->assertSame(55, $counter);

        Http::assertSentCount(55);
        $catUploads = Http::recorded(fn (Request $req) => $req['folder'] === 'CCTV_Shopping/category_images');
        $prodUploads = Http::recorded(fn (Request $req) => $req['folder'] === 'CCTV_Shopping/product_images');
        $this->assertCount(5, $catUploads);
        $this->assertCount(50, $prodUploads);

        $this->assertTrue(str_starts_with(
            (string) Category::where('code', 'DM12')->value('image_url'),
            'https://res.cloudinary.com/demo-cloud/image/upload/'
        ));

        // Second run must skip all already-uploaded Cloudinary URLs.
        $this->artisan('catalog:seed-extra', [
            'username' => $owner->username,
            '--stock' => '10',
            '--upload-images' => true,
        ])->assertExitCode(0);

        Http::assertSentCount(55);
    }

    public function test_rejects_non_owner_username(): void
    {
        User::factory()->create([
            'username' => 'customer_only',
            'is_owner' => false,
        ]);

        $this->artisan('catalog:seed-extra', ['username' => 'customer_only'])
            ->assertExitCode(1);

        $this->assertSame(0, Category::count());
        $this->assertSame(0, Product::count());
    }
}
