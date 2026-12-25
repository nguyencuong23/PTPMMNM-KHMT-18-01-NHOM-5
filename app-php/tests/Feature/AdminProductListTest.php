<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\AdminCounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminProductListTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_are_reused_and_invalidated_only_after_commit(): void
    {
        $product = Product::factory()->create(['is_active' => true]);
        $this->assertSame(['total' => 1, 'active' => 1], AdminCounts::products());
        $this->assertSame(1, AdminCounts::skus());

        DB::beginTransaction();
        $product->update(['is_active' => false]);
        DB::rollBack();
        DB::enableQueryLog();
        $this->assertSame(1, AdminCounts::products()['active']);
        $this->assertSame(1, AdminCounts::skus());
        $this->assertSame([], DB::getQueryLog());
        DB::disableQueryLog();

        DB::transaction(fn () => $product->refresh()->update(['is_active' => false]));
        $this->assertSame(0, AdminCounts::products()['active']);
        Product::factory()->create();
        $this->assertSame(2, AdminCounts::skus());
    }

    public function test_storefront_filters_active_names_and_preserves_search_across_pages(): void
    {
        Product::factory()->count(13)->sequence(fn ($sequence) => [
            'stock_code' => 'BLUE-'.chr(65 + $sequence->index),
        ])->create(['name' => 'Ribbon blue', 'is_active' => true]);
        Product::factory()->hidden()->create(['name' => 'Ribbon hidden']);
        Product::factory()->create(['stock_code' => 'RIBBON', 'name' => '100% Cotton', 'is_active' => true]);

        $this->get('/?q=%20ribb%20')->assertOk()->assertSee('14 sản phẩm phù hợp')
            ->assertSee('q=ribb&amp;page=2#san-pham', false)->assertDontSee('Ribbon hidden')->assertSee('100% Cotton');
        $this->get('/products/suggest?q=ribb')->assertJsonPath('items.0.name', '100% Cotton');
        $this->get('/?q=ribb&page=2')->assertSee('Ribbon blue');
        $this->get('/?q=ribb&page=99')->assertRedirect(route('home', ['q' => 'ribb', 'page' => 2]));
        $this->get('/?q=%25')->assertSee('100% Cotton')->assertDontSee('Ribbon blue');
        $this->get('/?q=_')->assertSee('Không tìm thấy sản phẩm phù hợp.');
        $this->get('/?q=0')->assertSee('100% Cotton')->assertDontSee('Ribbon blue');
    }

    public function test_storefront_suggest_by_codes_and_vietnamese_quick_filters(): void
    {
        $kitchenCat = \App\Models\Category::create(['code' => 'DM06', 'name' => 'Nhà bếp']);
        $mugCat = \App\Models\Category::create(['code' => 'DM16', 'name' => 'Trà & cà phê']);
        $techCat = \App\Models\Category::create(['code' => 'DM12', 'name' => 'Công nghệ']);
        Product::factory()->create(['stock_code' => '23664', 'name' => 'Cốc sứ họa tiết tiệm hoa', 'category_id' => $mugCat->id, 'is_active' => true]);
        Product::factory()->create(['stock_code' => '23251', 'name' => 'Cốc men sứ viền đỏ cổ điển', 'category_id' => $mugCat->id, 'is_active' => true]);
        Product::factory()->create(['stock_code' => 'EX1201', 'name' => 'Chuột không dây', 'category_id' => $techCat->id, 'is_active' => true]);
        Product::factory()->hidden()->create(['stock_code' => '37330', 'name' => 'Cốc sứ chấm bi ẩn', 'category_id' => $mugCat->id]);

        $this->get('/products/suggest?codes=23664,23251,37330')
            ->assertOk()
            ->assertJsonCount(2, 'items');

        $this->get('/')
            ->assertOk()
            ->assertSee('codes=23664%2C23251%2C37330', false)
            ->assertSee('Góc<br>nhà bếp', false)
            ->assertSee('Xem sản phẩm')
            ->assertSee('href="'.route('home', ['category' => $kitchenCat->slug]).'#san-pham"', false)
            ->assertSee('data-cat-prev', false)
            ->assertSee('data-cat-next', false)
            ->assertSee('category='.$mugCat->slug, false)
            ->assertSee('category='.$techCat->slug, false)
            ->assertDontSee('q=MUG', false)
            ->assertDontSee('q=BAG', false)
            ->assertDontSee('q=LIGHT', false)
            ->assertDontSee('q=BOX', false)
            ->assertDontSee('q=CLOCK', false);

        $this->get('/?category='.$techCat->slug)
            ->assertOk()
            ->assertSee('Chuột không dây')
            ->assertDontSee('Cốc sứ họa tiết tiệm hoa')
            ->assertSee('name="category" value="'.$techCat->slug.'"', false);

        // Unknown category slug is ignored cleanly.
        $this->get('/?category=khong-ton-tai')
            ->assertOk()
            ->assertSee('Chuột không dây')
            ->assertSee('Cốc sứ họa tiết tiệm hoa');
    }

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_guests_and_non_owners_cannot_access_admin_product_list(): void
    {
        $this->get('/admin/products')->assertRedirect(route('login'));

        $customer = User::factory()->create(['is_owner' => false]);
        $this->actingAs($customer)->get('/admin/products')->assertForbidden();
    }

    public function test_owner_sees_all_products_including_hidden_with_matching_actions(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        $activeProduct = Product::factory()->create([
            'stock_code' => 'DEMO-BC',
            'name' => 'Bàn chải đánh răng',
            'unit_price' => '20000.00',
            'is_active' => true,
        ]);

        $hiddenProduct = Product::factory()->hidden()->create([
            'stock_code' => 'DEMO-KDR',
            'name' => 'Kem đánh răng',
            'unit_price' => '25000.50',
        ]);

        $response = $this->actingAs($owner)->get(route('admin.products.index'));

        $response->assertOk()
            ->assertSee('Thêm sản phẩm')
            ->assertSee('/admin/products/create', false)
            ->assertSee('DEMO-BC')
            ->assertSee('Bàn chải đánh răng')
            ->assertSee('20.000')
            ->assertSee('Đang bán')
            ->assertSee('DEMO-KDR')
            ->assertSee('Kem đánh răng')
            ->assertSee('25.000,50')
            ->assertSee('data-col-range="2"', false)
            ->assertSee('data-range-min="0"', false)
            ->assertSee('data-range-max="25001"', false)
            ->assertSee('Đã ẩn')
            ->assertSee('/admin/products/'.$activeProduct->id.'/edit', false)
            ->assertSee('/admin/products/'.$hiddenProduct->id.'/edit', false)
            ->assertSee('/admin/products/'.$activeProduct->id.'/hide', false)
            ->assertDontSee('/admin/products/'.$hiddenProduct->id.'/hide', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertDontSee('name="_method" value="DELETE"', false)
            ->assertDontSee('data-delete-modal', false);
    }

    public function test_owner_can_filter_products_by_status_and_invalid_filter_shows_all(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        Product::factory()->create([
            'stock_code' => 'ACT-01',
            'name' => 'Khăn mặt cotton',
            'is_active' => true,
        ]);

        Product::factory()->hidden()->create([
            'stock_code' => 'HID-01',
            'name' => 'Xà phòng cũ',
        ]);

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('ACT-01')
            ->assertDontSee('HID-01');

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['status' => 'hidden']))
            ->assertOk()
            ->assertSee('HID-01')
            ->assertDontSee('ACT-01');

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['status' => 'unexpected']))
            ->assertOk()
            ->assertSee('ACT-01')
            ->assertSee('HID-01');
    }

    public function test_owner_sees_empty_state_when_no_products_exist(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Chưa có sản phẩm nào')
            ->assertSee('Thêm sản phẩm');
    }

    public function test_admin_dashboard_shows_live_product_stats_and_links_to_product_list(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        Product::factory()->count(2)->create(['is_active' => true]);
        Product::factory()->hidden()->create([
            'stock_code' => 'DASH-HID',
            'name' => 'Sản phẩm ẩn gần đây',
            'unit_price' => '18000.00',
        ]);

        $this->actingAs($owner)
            ->get(route('admin'))
            ->assertOk()
            ->assertSee(route('admin.products.index'), false)
            ->assertSee('Tổng sản phẩm')
            ->assertSee('Đang bán')
            ->assertSee('Đã ẩn')
            ->assertSee('DASH-HID')
            ->assertSee('Sản phẩm ẩn gần đây')
            ->assertSee('18.000');
    }

    public function test_product_list_includes_zero_reload_filter_hooks(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        Product::factory()->create(['is_active' => true]);

        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('admin-products.js', false)
            ->assertSee('data-can-filter-locally="true"', false)
            ->assertSee('data-filter-tab="all"', false)
            ->assertSee('data-filter-tab="active"', false)
            ->assertSee('data-filter-tab="hidden"', false)
            ->assertSee('data-product-status="active"', false);
    }

    public function test_product_model_formats_unit_price_and_active_scope(): void
    {
        $whole = Product::factory()->create(['unit_price' => '20000.00', 'is_active' => true]);
        $decimal = Product::factory()->create(['unit_price' => '2.55', 'is_active' => true]);
        $max = Product::factory()->hidden()->create(['unit_price' => '9999999999.99']);

        $this->assertSame('20.000 VNĐ', $whole->formattedUnitPrice());
        $this->assertSame('2,55 VNĐ', $decimal->formattedUnitPrice());
        $this->assertSame('9.999.999.999,99 VNĐ', $max->formattedUnitPrice());
        $this->assertSame(2, Product::active()->count());
        $this->assertSame(3, Product::count());
    }

    public function test_delete_product_route_is_not_available(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $product = Product::factory()->create(['stock_code' => 'KEEP-DB']);

        $this->actingAs($owner)
            ->delete("/admin/products/{$product->id}")
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_code' => 'KEEP-DB',
        ]);
    }

    public function test_owner_can_search_products_by_code_or_name_with_status_filter_and_wildcard_escaping(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        Product::factory()->create([
            'stock_code' => 'VS-01',
            'name' => 'Bàn chải tre',
            'is_active' => true,
        ]);
        Product::factory()->hidden()->create([
            'stock_code' => 'VS-02',
            'name' => 'Bàn chải cũ',
        ]);
        Product::factory()->create([
            'stock_code' => 'KM-50',
            'name' => 'Khăn mặt giảm 50%',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'stock_code' => 'KM-500',
            'name' => 'Khăn mặt 500g',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'stock_code' => 'A_B',
            'name' => 'Sữa tắm A_B',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'stock_code' => 'AXB',
            'name' => 'Sữa tắm AXB',
            'is_active' => true,
        ]);

        DB::enableQueryLog();
        $this->actingAs($owner)
            ->get(route('admin.products.index', ['q' => 'vs-01']))
            ->assertOk()
            ->assertSee('VS-01')
            ->assertDontSee('VS-02');
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertTrue(collect($queries)->contains(fn (array $q): bool => str_contains($q['query'], "LOWER(stock_code) LIKE ? ESCAPE '!'")
            && in_array('%vs-01%', $q['bindings'], true)));

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['q' => 'VS-']))
            ->assertOk()
            ->assertSee('VS-01')
            ->assertSee('VS-02')
            ->assertDontSee('KM-50')
            ->assertSee('Xóa lọc');

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['q' => 'Bàn chải', 'status' => 'active']))
            ->assertOk()
            ->assertSee('VS-01')
            ->assertDontSee('VS-02');

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['q' => '50%']))
            ->assertOk()
            ->assertSee('KM-50')
            ->assertDontSee('KM-500');

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['q' => 'A_B']))
            ->assertOk()
            ->assertSee('Sữa tắm A_B')
            ->assertDontSee('Sữa tắm AXB');

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['q' => 'khong-ton-tai']))
            ->assertOk()
            ->assertSee('Không tìm thấy sản phẩm phù hợp')
            ->assertSee('khong-ton-tai');
    }

    public function test_admin_product_list_redirects_out_of_range_or_invalid_page_preserving_filters(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        Product::factory()->count(26)->create(['is_active' => true]);
        Product::factory()->hidden()->create(['stock_code' => 'ONLY-HID']);

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['status' => 'active', 'page' => 2]))
            ->assertOk()
            ->assertSee('Hiển thị 26–26 / 26 sản phẩm')
            ->assertSee('aria-current="page">2<', false)
            ->assertSee('Trang trước');

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['status' => 'active', 'page' => 5]))
            ->assertRedirect(route('admin.products.index', ['status' => 'active', 'page' => 2]));

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['status' => 'hidden', 'page' => 2]))
            ->assertRedirect(route('admin.products.index', ['status' => 'hidden']));

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['status' => 'active', 'page' => 0]))
            ->assertRedirect(route('admin.products.index', ['status' => 'active']));

        $this->actingAs($owner)
            ->get('/admin/products?status=active&page=abc')
            ->assertRedirect(route('admin.products.index', ['status' => 'active']));

        $this->actingAs($owner)
            ->get('/admin/products?page[]=2')
            ->assertRedirect(route('admin.products.index'));
    }

    public function test_editing_product_from_page_two_returns_to_same_page_and_filter_after_save(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $oldest = Product::factory()->create([
            'stock_code' => 'PAGE2-01',
            'name' => 'Sản phẩm trang hai',
            'unit_price' => '15000.00',
            'is_active' => true,
        ]);
        Product::factory()->count(25)->create(['is_active' => true]);

        $pageTwoUrl = route('admin.products.index', ['status' => 'active', 'page' => 2]);
        $editUrl = route('admin.products.edit', [
            'product' => $oldest,
            'status' => 'active',
            'page' => 2,
        ]);

        $this->actingAs($owner)
            ->get($pageTwoUrl)
            ->assertOk()
            ->assertSee('PAGE2-01')
            ->assertSee(e($editUrl), false);

        $this->actingAs($owner)
            ->get($editUrl)
            ->assertOk()
            ->assertSee('name="return_status" value="active"', false)
            ->assertSee('name="return_page" value="2"', false)
            ->assertSee(e($pageTwoUrl), false);

        // Validation failure keeps return_status and return_page via old()
        $this->actingAs($owner)
            ->from($editUrl)
            ->put(route('admin.products.update', $oldest), [
                'name' => '',
                'unit_price' => '0',
                'return_status' => 'active',
                'return_page' => '2',
            ])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors(['name', 'unit_price']);

        $this->actingAs($owner)
            ->get(route('admin.products.edit', $oldest))
            ->assertOk()
            ->assertSee('name="return_status" value="active"', false)
            ->assertSee('name="return_page" value="2"', false);

        // Saving returns directly to page 2 with filter preserved
        $this->actingAs($owner)
            ->put(route('admin.products.update', $oldest), [
                'name' => 'Sản phẩm trang hai mới',
                'unit_price' => '19500.00',
                'return_status' => 'active',
                'return_page' => '2',
            ])
            ->assertRedirect($pageTwoUrl)
            ->assertSessionHas('status', 'Đã cập nhật sản phẩm thành công.');

        $this->actingAs($owner)
            ->get($pageTwoUrl)
            ->assertOk()
            ->assertSee('Đã cập nhật sản phẩm thành công.')
            ->assertSee('PAGE2-01')
            ->assertSee('Sản phẩm trang hai mới')
            ->assertSee('19.500');
    }

    public function test_storefront_paginates_active_products_and_redirects_out_of_range_pages(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $code = sprintf('ACT-%02d', $i);
            Product::factory()->create([
                'stock_code' => $code,
                'name' => "Sản phẩm đang bán {$i}",
                'unit_price' => '12000.00',
                'is_active' => true,
            ]);
        }

        Product::factory()->hidden()->create([
            'stock_code' => 'HID-01',
            'name' => 'Sản phẩm đã ẩn một',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('ACT-15')
            ->assertSee('ACT-04')
            ->assertDontSee('ACT-03')
            ->assertDontSee('ACT-01')
            ->assertDontSee('HID-01')
            ->assertSee('aria-current="page">1</span>', false)
            ->assertSee('page=2#san-pham', false)
            ->assertDontSee('rel="prev"', false)
            ->assertSee('Trang sau');

        $this->get(route('home', ['page' => 2]))
            ->assertOk()
            ->assertSee('ACT-03')
            ->assertSee('ACT-02')
            ->assertSee('ACT-01')
            ->assertDontSee('ACT-15')
            ->assertDontSee('HID-01')
            ->assertSee('aria-current="page">2</span>', false)
            ->assertSee('page=1#san-pham', false)
            ->assertDontSee('rel="next"', false)
            ->assertSee('Trang trước');

        $this->get(route('home', ['page' => 99]))
            ->assertRedirect(route('home', ['page' => 2]));

        $this->get(route('home', ['page' => 0]))
            ->assertRedirect(route('home'));

        $this->get('/?page=abc')
            ->assertRedirect(route('home'));
    }

    public function test_admin_product_list_filters_across_pages_by_column_params_and_renders_status_dropdown(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        Product::factory()->count(26)->sequence(fn ($sequence) => [
            'stock_code' => sprintf('BULK-%02d', $sequence->index + 1),
        ])->create([
            'name' => 'Sản phẩm đại trà',
            'unit_price' => '50000.00',
            'is_active' => true,
        ]);

        Product::factory()->create([
            'stock_code' => 'VIP-99',
            'name' => 'Ấm trà gốm Bát Tràng',
            'unit_price' => '180000.00',
            'is_active' => true,
        ]);
        Product::factory()->hidden()->create([
            'stock_code' => 'VIP-00',
            'name' => 'Ấm trà ẩn',
            'unit_price' => '250000.00',
        ]);

        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('data-category-picker', false)
            ->assertSee('data-server-col="status"', false)
            ->assertSee('data-server-range="price"', false)
            ->assertSee('data-range-max="250000"', false);

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['code' => 'vip-']))
            ->assertOk()
            ->assertSee('VIP-99')
            ->assertSee('VIP-00')
            ->assertDontSee('BULK-01');

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['name' => 'Bát Tràng']))
            ->assertOk()
            ->assertSee('VIP-99')
            ->assertDontSee('VIP-00')
            ->assertDontSee('BULK-01');

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['price_min' => 100000, 'price_max' => 200000]))
            ->assertOk()
            ->assertSee('VIP-99')
            ->assertDontSee('VIP-00')
            ->assertDontSee('BULK-01');

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['price_min' => 100000, 'status' => 'hidden']))
            ->assertOk()
            ->assertSee('VIP-00')
            ->assertDontSee('VIP-99');

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['sort' => 'status', 'dir' => 'asc']))
            ->assertOk()
            ->assertSee('VIP-00')
            ->assertSee('data-server-sort="status" aria-sort="ascending"', false);

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['sort' => 'price', 'dir' => 'desc']))
            ->assertOk()
            ->assertSee('VIP-00')
            ->assertSee('data-server-sort="price" aria-sort="descending"', false);
    }
}
