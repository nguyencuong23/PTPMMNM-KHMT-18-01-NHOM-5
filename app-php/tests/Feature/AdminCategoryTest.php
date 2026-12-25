<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_non_owner_cannot_access_categories_admin(): void
    {
        $customer = User::factory()->create(['is_owner' => false]);

        $this->actingAs($customer)
            ->get(route('admin.categories.index'))
            ->assertForbidden();
    }

    public function test_owner_can_crud_categories_with_cloudinary_and_deleting_nullifies_products(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        config([
            'services.cloudinary.cloud_name' => 'demo-cloud',
            'services.cloudinary.api_key' => 'demo-key',
            'services.cloudinary.api_secret' => 'demo-secret',
            'services.cloudinary.folder' => 'test-folder',
        ]);
        Http::fake([
            'https://api.cloudinary.com/v1_1/demo-cloud/image/upload' => Http::response([
                'secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v1/categories/decor.png',
            ]),
            'https://api.cloudinary.com/v1_1/demo-cloud/image/destroy' => Http::response([
                'result' => 'ok',
            ]),
        ]);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');
        $this->actingAs($owner)->post(route('admin.categories.store'), [
            'code' => 'dtt',
            'name' => 'Đồ trang trí',
            'image' => UploadedFile::fake()->createWithContent('decor.png', $png),
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::where('name', 'Đồ trang trí')->firstOrFail();
        $this->assertSame('DTT', $category->code);
        $this->assertSame('https://res.cloudinary.com/demo-cloud/image/upload/v1/categories/decor.png', $category->image_url);
        Http::assertSent(function ($request) {
            $fields = collect($request->data())->pluck('contents', 'name')->all();

            return ($fields['folder'] ?? '') === 'test-folder/category_images';
        });

        // Duplicate code (case-insensitive) is rejected.
        $this->actingAs($owner)->post(route('admin.categories.store'), [
            'code' => 'dtt',
            'name' => 'Danh mục khác',
        ])->assertSessionHasErrors('code');

        // Duplicate name (case-insensitive) is rejected.
        $this->actingAs($owner)->post(route('admin.categories.store'), [
            'code' => 'DTT2',
            'name' => 'đồ trang trí',
        ])->assertSessionHasErrors('name');

        // Product inherits category image when product.image_url is null, and overrides when set.
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'image_url' => null,
        ]);
        $this->assertSame($category->image_url, $product->fresh()->photoPath());

        $product->update(['image_url' => 'https://example.com/custom.jpg']);
        $this->assertSame('https://example.com/custom.jpg', $product->fresh()->photoPath());

        // Sidebar shows Danh mục with count badge and hides Đang bán / Đã ẩn sublinks.
        $response = $this->actingAs($owner)->get(route('admin.categories.index', ['q' => 'dtt']));
        $response->assertOk()->assertSee('DTT')->assertSee('Đồ trang trí');
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/adm-submenu[\s\S]*Danh mục[\s\S]*sidebar-count[^>]*>1</u', $html);
        $this->assertStringNotContainsString(route('admin.products.index', ['status' => 'active']), $html);
        $this->assertStringNotContainsString(route('admin.products.index', ['status' => 'hidden']), $html);

        // Update category.
        $this->actingAs($owner)->put(route('admin.categories.update', $category), [
            'code' => 'TRANG-TRI',
            'name' => 'Trang trí nhà',
            'image_url' => 'https://example.com/decor-new.jpg',
        ])->assertRedirect(route('admin.categories.index'));
        $this->assertSame('TRANG-TRI', $category->fresh()->code);
        $this->assertSame('Trang trí nhà', $category->fresh()->name);
        $this->assertSame('https://example.com/decor-new.jpg', $category->fresh()->image_url);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.cloudinary.com/v1_1/demo-cloud/image/destroy'
            && ($request['public_id'] ?? '') === 'categories/decor');

        // Delete category nullifies products.category_id.
        $this->actingAs($owner)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertNull($product->fresh()->category_id);
    }

    public function test_categories_index_supports_server_column_filters_and_sorting(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $emptyCat = Category::create(['code' => 'CAT-A', 'name' => 'Rỗng']);
        $fullCat = Category::create(['code' => 'CAT-B', 'name' => 'Đầy đủ']);
        Product::factory()->count(3)->create(['category_id' => $fullCat->id]);

        $this->actingAs($owner)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('data-server-range="count"', false)
            ->assertSee('data-range-max="3"', false)
            ->assertSee('data-server-sort="products_count"', false);

        $this->actingAs($owner)
            ->get(route('admin.categories.index', ['code' => 'cat-b']))
            ->assertOk()
            ->assertSee('Đầy đủ')
            ->assertDontSee('CAT-A');

        $this->actingAs($owner)
            ->get(route('admin.categories.index', ['count_min' => 2, 'count_max' => 3]))
            ->assertOk()
            ->assertSee('Đầy đủ')
            ->assertDontSee($emptyCat->name);

        $this->actingAs($owner)
            ->get(route('admin.categories.index', ['sort' => 'products_count', 'dir' => 'desc']))
            ->assertOk()
            ->assertSee('data-server-sort="products_count" aria-sort="descending"', false);
    }
}
