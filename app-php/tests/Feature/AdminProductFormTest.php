<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductFormTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_guests_and_non_owners_cannot_create_update_or_delete_products(): void
    {
        $product = Product::factory()->create(['stock_code' => 'BC-01']);

        $this->get('/admin/products/create')->assertRedirect(route('login'));
        $this->post('/admin/products', ['stall' => 'BC', 'name' => 'Test', 'unit_price' => '10000'])
            ->assertRedirect(route('login'));
        $this->get("/admin/products/{$product->id}/edit")->assertRedirect(route('login'));
        $this->put("/admin/products/{$product->id}", ['name' => 'Changed', 'unit_price' => '15000'])
            ->assertRedirect(route('login'));
        $this->delete("/admin/products/{$product->id}")->assertRedirect(route('login'));

        $customer = User::factory()->create(['is_owner' => false]);
        $this->actingAs($customer)->get('/admin/products/create')->assertForbidden();
        $this->actingAs($customer)->post('/admin/products', ['stall' => 'BC', 'name' => 'Test', 'unit_price' => '10000'])
            ->assertForbidden();
        $this->actingAs($customer)->get("/admin/products/{$product->id}/edit")->assertForbidden();
        $this->actingAs($customer)->put("/admin/products/{$product->id}", ['name' => 'Changed', 'unit_price' => '15000'])
            ->assertForbidden();
        $this->actingAs($customer)->delete("/admin/products/{$product->id}")->assertForbidden();

        $this->assertDatabaseCount('products', 1);
        $this->assertSame('BC-01', $product->fresh()->stock_code);
    }

    public function test_create_reads_real_database_prefixes_and_increments_per_group(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        Product::factory()->create(['stock_code' => 'BC-01', 'name' => 'Bàn chải tre mềm', 'unit_price' => '25000.00']);
        Product::factory()->create(['stock_code' => 'KDR-01', 'name' => 'Kem đánh răng bạc hà', 'unit_price' => '32000.00']);
        Product::factory()->create(['stock_code' => 'XP-01', 'name' => 'Xà phòng rửa tay', 'unit_price' => '18000.00']);

        $this->actingAs($owner)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('name="stall"', false)
            ->assertSee('BC-02')
            ->assertSee('KDR-02')
            ->assertSee('XP-02')
            ->assertDontSee('VS-001')
            ->assertDontSee('name="stock_code"', false);

        // 2nd product in BC -> BC-02 (manual stock_code is ignored)
        $this->actingAs($owner)
            ->post(route('admin.products.store'), [
                'stall' => 'BC',
                'stock_code' => 'MANUAL-999',
                'name' => 'Bàn chải điện tử',
                'unit_price' => '120000',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Đã thêm sản phẩm (BC-02) thành công.');

        $secondBc = Product::where('stock_code', 'BC-02')->firstOrFail();
        $this->assertSame('Bàn chải điện tử', $secondBc->name);
        $this->assertSame('120000.00', $secondBc->unit_price);
        $this->assertTrue($secondBc->is_active);
        $this->assertDatabaseMissing('products', ['stock_code' => 'MANUAL-999']);

        // 3rd product in BC -> BC-03
        $this->actingAs($owner)
            ->post(route('admin.products.store'), [
                'stall' => 'BC',
                'name' => 'Bàn chải trẻ em',
                'unit_price' => '19000',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Đã thêm sản phẩm (BC-03) thành công.');

        // 2nd product in KDR -> KDR-02
        $this->actingAs($owner)
            ->post(route('admin.products.store'), [
                'stall' => 'KDR',
                'name' => 'Kem đánh răng than tre',
                'unit_price' => '35000.50',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Đã thêm sản phẩm (KDR-02) thành công.');

        // Brand-new group via __new__ -> KM-01, then next is KM-02
        $this->actingAs($owner)
            ->post(route('admin.products.store'), [
                'stall' => '__new__',
                'new_stall' => 'km',
                'name' => 'Khăn mặt cotton',
                'unit_price' => '29000',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Đã thêm sản phẩm (KM-01) thành công.');

        $this->assertSame('KM-02', Product::nextStockCodeForPrefix('KM'));
    }

    public function test_create_rejects_invented_stall_not_in_database_and_reopens_drawer(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        Product::factory()->create(['stock_code' => 'BC-01']);

        $this->actingAs($owner)
            ->from(route('admin.products.index'))
            ->followingRedirects()
            ->post(route('admin.products.store'), [
                '_form_mode' => 'create',
                'stall' => 'VS',
                'name' => '',
                'unit_price' => '0',
            ])
            ->assertOk()
            ->assertSee('Vui lòng kiểm tra các trường được báo lỗi.')
            ->assertSee('Nhóm mã không tồn tại trong dữ liệu cửa hàng.')
            ->assertSee('Nhập tên sản phẩm, tối đa 255 ký tự.')
            ->assertSee('Đơn giá phải lớn hơn 0.')
            ->assertSee('data-product-drawer', false)
            ->assertDontSee('data-product-drawer'."\n".'    hidden', false);
    }

    public function test_edit_displays_readonly_stock_code_and_update_only_changes_name_and_price(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $product = Product::factory()->create([
            'stock_code' => 'BC-01',
            'name' => 'Bàn chải',
            'unit_price' => '20000.00',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Sửa sản phẩm')
            ->assertSee('BC-01')
            ->assertDontSee('name="stock_code"', false)
            ->assertDontSee('name="stall"', false);

        $this->actingAs($owner)
            ->put(route('admin.products.update', $product), [
                'stall' => 'KDR',
                'stock_code' => 'HACKED-999',
                'is_active' => false,
                'name' => 'Bàn chải lông mềm',
                'unit_price' => '25000.50',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Đã cập nhật sản phẩm thành công.');

        $product->refresh();
        $this->assertSame('BC-01', $product->stock_code);
        $this->assertSame('Bàn chải lông mềm', $product->name);
        $this->assertSame('25000.50', $product->unit_price);
        $this->assertTrue($product->is_active);

        $this->actingAs($owner)
            ->patch(route('admin.products.update', $product), [
                'stock_code' => 'ANOTHER-TRY',
                'name' => 'Bàn chải cao cấp',
                'unit_price' => '30000',
            ])
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('BC-01', $product->stock_code);
        $this->assertSame('Bàn chải cao cấp', $product->name);
        $this->assertSame('30000.00', $product->unit_price);
    }

    public function test_edit_validation_error_from_drawer_reopens_drawer_in_edit_mode(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $product = Product::factory()->create([
            'stock_code' => 'KDR-01',
            'name' => 'Kem đánh răng',
            'unit_price' => '22000.00',
        ]);

        $this->actingAs($owner)
            ->from(route('admin.products.index'))
            ->followingRedirects()
            ->put(route('admin.products.update', $product), [
                '_form_mode' => 'edit',
                '_editing_product_id' => $product->id,
                'name' => 'Kem đánh răng mới',
                'unit_price' => 'abc',
            ])
            ->assertOk()
            ->assertSee('Vui lòng kiểm tra các trường được báo lỗi.')
            ->assertSee('Đơn giá phải là số.')
            ->assertSee('Sửa sản phẩm')
            ->assertSee('KDR-01')
            ->assertSee('Kem đánh răng mới');

        $this->assertSame('22000.00', $product->fresh()->unit_price);
    }

    public function test_owner_can_delete_product_from_admin_list(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $product = Product::factory()->create([
            'stock_code' => 'XP-01',
            'name' => 'Xà phòng rửa tay',
            'unit_price' => '18000.00',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Xóa')
            ->assertSee('data-delete-modal', false)
            ->assertSee(route('admin.products.destroy', $product), false);

        $this->actingAs($owner)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Đã xóa sản phẩm "Xà phòng rửa tay".');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);

        $this->actingAs($owner)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Đã xóa sản phẩm &quot;Xà phòng rửa tay&quot;.', false)
            ->assertSee('Chưa có sản phẩm nào')
            ->assertDontSee('data-product-code="XP-01"', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Xà phòng rửa tay')
            ->assertDontSee('XP-01');
    }
}
