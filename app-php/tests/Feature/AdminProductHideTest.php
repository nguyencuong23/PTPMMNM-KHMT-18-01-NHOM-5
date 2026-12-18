<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductHideTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_guests_and_non_owners_cannot_hide_products(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $this->patch(route('admin.products.hide', $product))
            ->assertRedirect(route('login'));

        $customer = User::factory()->create(['is_owner' => false]);
        $this->actingAs($customer)
            ->patch(route('admin.products.hide', $product))
            ->assertForbidden();

        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_get_request_to_hide_endpoint_is_not_allowed(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($owner)
            ->get("/admin/products/{$product->id}/hide")
            ->assertMethodNotAllowed();

        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_owner_can_hide_product_preserving_database_record_and_removing_from_storefront(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        $activeKeep = Product::factory()->create([
            'stock_code' => 'KEEP-01',
            'name' => 'Khăn mặt sợi tre',
            'unit_price' => '35000.00',
            'is_active' => true,
        ]);

        $toHide = Product::factory()->create([
            'stock_code' => 'HIDE-01',
            'name' => 'Bàn chải mẫu cũ',
            'unit_price' => '18000.00',
            'is_active' => true,
        ]);

        // Before hiding: both appear on storefront
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Khăn mặt sợi tre')
            ->assertSee('Bàn chải mẫu cũ');

        // Owner clicks Hide
        $this->actingAs($owner)
            ->patch(route('admin.products.hide', $toHide))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Đã ẩn sản phẩm "Bàn chải mẫu cũ".');

        // Record still exists in database with is_active = false
        $this->assertDatabaseHas('products', [
            'id' => $toHide->id,
            'stock_code' => 'HIDE-01',
            'is_active' => false,
        ]);

        // Admin product list still shows hidden product, without its Hide button
        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Đã ẩn sản phẩm &quot;Bàn chải mẫu cũ&quot;.', false)
            ->assertSee('HIDE-01')
            ->assertSee('Bàn chải mẫu cũ')
            ->assertSee('Đã ẩn')
            ->assertSee(route('admin.products.hide', $activeKeep), false)
            ->assertDontSee(route('admin.products.hide', $toHide), false);

        // Storefront only displays active products
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Khăn mặt sợi tre')
            ->assertSee('35.000')
            ->assertDontSee('Bàn chải mẫu cũ')
            ->assertDontSee('HIDE-01');
    }

    public function test_hiding_an_already_hidden_product_is_idempotent(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $hidden = Product::factory()->hidden()->create(['stock_code' => 'ALREADY-01']);

        $this->actingAs($owner)
            ->patch(route('admin.products.hide', $hidden))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Sản phẩm đã ở trạng thái Đã ẩn.');

        $this->assertFalse($hidden->fresh()->is_active);
    }

    public function test_guests_and_non_owners_cannot_unhide_products(): void
    {
        $hidden = Product::factory()->hidden()->create();

        $this->patch(route('admin.products.unhide', $hidden))
            ->assertRedirect(route('login'));

        $customer = User::factory()->create(['is_owner' => false]);
        $this->actingAs($customer)
            ->patch(route('admin.products.unhide', $hidden))
            ->assertForbidden();

        $this->assertFalse($hidden->fresh()->is_active);
    }

    public function test_owner_can_unhide_product_and_restore_it_to_storefront(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $hidden = Product::factory()->hidden()->create([
            'stock_code' => 'RESTORE-01',
            'name' => 'Xà phòng thảo mộc',
            'unit_price' => '28000.00',
        ]);

        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Bỏ ẩn')
            ->assertSee(route('admin.products.unhide', $hidden), false)
            ->assertDontSee(route('admin.products.hide', $hidden), false);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Xà phòng thảo mộc');

        $this->actingAs($owner)
            ->patch(route('admin.products.unhide', $hidden))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Đã bỏ ẩn sản phẩm "Xà phòng thảo mộc".');

        $this->assertTrue($hidden->fresh()->is_active);

        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee(route('admin.products.hide', $hidden), false)
            ->assertDontSee(route('admin.products.unhide', $hidden), false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Xà phòng thảo mộc')
            ->assertSee('28.000');

        $this->actingAs($owner)
            ->patch(route('admin.products.unhide', $hidden))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Sản phẩm đã ở trạng thái Đang bán.');
    }

    public function test_hiding_last_product_on_page_two_redirects_to_page_one_keeping_filter_and_toast(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $oldest = Product::factory()->create([
            'stock_code' => 'LAST-P2',
            'name' => 'Món cuối trang hai',
            'is_active' => true,
        ]);
        Product::factory()->count(25)->create(['is_active' => true]);

        $pageTwoUrl = route('admin.products.index', ['status' => 'active', 'page' => 2]);
        $pageOneUrl = route('admin.products.index', ['status' => 'active']);

        $this->actingAs($owner)
            ->get($pageTwoUrl)
            ->assertOk()
            ->assertSee('LAST-P2');

        $this->actingAs($owner)
            ->patch(route('admin.products.hide', $oldest), [
                'status' => 'active',
                'page' => '2',
            ])
            ->assertRedirect($pageTwoUrl)
            ->assertSessionHas('status', 'Đã ẩn sản phẩm "Món cuối trang hai".');

        // Re-visiting page 2 now exceeds lastPage (1) and redirects cleanly to page 1 keeping the toast
        $this->actingAs($owner)
            ->get($pageTwoUrl)
            ->assertRedirect($pageOneUrl);

        $this->actingAs($owner)
            ->get($pageOneUrl)
            ->assertOk()
            ->assertSee('Đã ẩn sản phẩm &quot;Món cuối trang hai&quot;.', false)
            ->assertSee('data-products-table', false)
            ->assertDontSee('data-server-empty', false)
            ->assertDontSee('Không có sản phẩm phù hợp')
            ->assertDontSee('LAST-P2');
    }

    public function test_hiding_one_of_multiple_products_on_page_two_stays_on_page_two(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $firstOnPageTwo = Product::factory()->create([
            'stock_code' => 'STAY-P2',
            'name' => 'Món ở lại trang hai',
            'is_active' => true,
        ]);
        $secondOnPageTwo = Product::factory()->create([
            'stock_code' => 'HIDE-P2',
            'name' => 'Món bị ẩn trang hai',
            'is_active' => true,
        ]);
        Product::factory()->count(25)->create(['is_active' => true]);

        $pageTwoUrl = route('admin.products.index', ['status' => 'active', 'page' => 2]);

        $this->actingAs($owner)
            ->patch(route('admin.products.hide', $secondOnPageTwo), [
                'status' => 'active',
                'page' => '2',
            ])
            ->assertRedirect($pageTwoUrl)
            ->assertSessionHas('status', 'Đã ẩn sản phẩm "Món bị ẩn trang hai".');

        $this->actingAs($owner)
            ->get($pageTwoUrl)
            ->assertOk()
            ->assertSee('Đã ẩn sản phẩm &quot;Món bị ẩn trang hai&quot;.', false)
            ->assertSee('STAY-P2')
            ->assertDontSee('HIDE-P2')
            ->assertSee('Hiển thị 26–26 / 26 sản phẩm');
    }
}
