<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminProductListTest extends TestCase
{
    use RefreshDatabase;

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

        $this->assertSame('20.000', $whole->formattedUnitPrice());
        $this->assertSame('2,55', $decimal->formattedUnitPrice());
        $this->assertSame('9.999.999.999,99', $max->formattedUnitPrice());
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

    public function test_owner_can_filter_by_existing_stall_groups_and_edit_preserves_group(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        $soap = Product::factory()->create([
            'stock_code' => 'XP-01',
            'name' => 'Xà phòng thảo mộc',
            'is_active' => true,
        ]);
        Product::factory()->hidden()->create([
            'stock_code' => 'XP-02',
            'name' => 'Xà phòng cũ',
        ]);
        Product::factory()->create([
            'stock_code' => 'KDR-01',
            'name' => 'Kem đánh răng bạc hà',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'stock_code' => 'BC-01',
            'name' => 'Bàn chải tre',
            'is_active' => true,
        ]);

        // Dropdown lists only existing groups from database with counts
        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Tất cả gian hàng')
            ->assertSee('Gian hàng BC (1)')
            ->assertSee('Gian hàng KDR (1)')
            ->assertSee('Gian hàng XP (2)');

        // Filtering by group XP shows only XP products
        $groupUrl = route('admin.products.index', ['group' => 'XP']);
        $this->actingAs($owner)
            ->get($groupUrl)
            ->assertOk()
            ->assertSee('XP-01')
            ->assertSee('XP-02')
            ->assertDontSee('KDR-01')
            ->assertDontSee('BC-01')
            ->assertSee('Xóa lọc');

        // Combining group + status filter
        $this->actingAs($owner)
            ->get(route('admin.products.index', ['group' => 'XP', 'status' => 'active']))
            ->assertOk()
            ->assertSee('XP-01')
            ->assertDontSee('XP-02')
            ->assertDontSee('KDR-01');

        // Unknown group falls back safely to all products
        $this->actingAs($owner)
            ->get(route('admin.products.index', ['group' => 'KHONGCO']))
            ->assertOk()
            ->assertSee('XP-01')
            ->assertSee('KDR-01')
            ->assertSee('BC-01');

        // Editing from filtered group preserves group on return
        $editUrl = route('admin.products.edit', ['product' => $soap, 'group' => 'XP']);
        $this->actingAs($owner)
            ->get($editUrl)
            ->assertOk()
            ->assertSee('name="return_group" value="XP"', false)
            ->assertSee(e($groupUrl), false);

        $this->actingAs($owner)
            ->put(route('admin.products.update', $soap), [
                'name' => 'Xà phòng thảo mộc mới',
                'unit_price' => '29000.00',
                'return_group' => 'XP',
            ])
            ->assertRedirect($groupUrl)
            ->assertSessionHas('status', 'Đã cập nhật sản phẩm thành công.');
    }

    public function test_group_filter_keeps_numeric_prefix_selected_and_matches_mixed_case_codes(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        foreach (['123-01', 'xp-01', 'Xp_02', 'XPK-01'] as $code) {
            Product::factory()->create(['stock_code' => $code]);
        }

        $this->actingAs($owner)->get(route('admin.products.index', ['group' => '123']))
            ->assertOk()
            ->assertSee('<option value="123" selected>', false)
            ->assertSee('123-01')
            ->assertDontSee('xp-01');

        $this->get(route('admin.products.index', ['group' => 'XP']))
            ->assertOk()
            ->assertSee('Gian hàng XP (2)')
            ->assertSee('xp-01')
            ->assertSee('Xp_02')
            ->assertDontSee('XPK-01');
    }

    public function test_group_counts_include_codes_beyond_the_first_batch(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        foreach (array_chunk(range(1, 1001), 100) as $batch) {
            Product::insert(array_map(fn (int $id) => [
                'stock_code' => "BC-{$id}",
                'name' => 'Bàn chải',
                'unit_price' => '12000',
            ], $batch));
        }

        $this->actingAs($owner)->get(route('admin.products.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Gian hàng BC (1001)');
    }

    public function test_admin_product_list_redirects_out_of_range_or_invalid_page_preserving_filters(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        Product::factory()->count(26)->create(['is_active' => true]);
        Product::factory()->hidden()->create(['stock_code' => 'ONLY-HID']);

        $this->actingAs($owner)
            ->get(route('admin.products.index', ['status' => 'active', 'page' => 2]))
            ->assertOk()
            ->assertSee('Trang 2 / 2')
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
            ->assertSee('Trang 1 / 2')
            ->assertSee('Trang sau');

        $this->get(route('home', ['page' => 2]))
            ->assertOk()
            ->assertSee('ACT-03')
            ->assertSee('ACT-02')
            ->assertSee('ACT-01')
            ->assertDontSee('ACT-15')
            ->assertDontSee('HID-01')
            ->assertSee('Trang 2 / 2')
            ->assertSee('Trang trước');

        $this->get(route('home', ['page' => 99]))
            ->assertRedirect(route('home', ['page' => 2]));

        $this->get(route('home', ['page' => 0]))
            ->assertRedirect(route('home'));

        $this->get('/?page=abc')
            ->assertRedirect(route('home'));
    }
}
