<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('name="_method" value="PATCH"', false);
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
}
