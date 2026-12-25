<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkuManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_price_sync_and_no_stock_assumption(): void
    {
        $product = Product::factory()->create(['stock_code' => 'A23']);
        $sku = $product->skus()->sole();
        $this->assertTrue($sku->is_primary);
        $this->assertSame('A23', $sku->code);
        $this->assertNull($sku->stock);
        $this->assertFalse($sku->sellable());
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertSee('Chưa xác định tồn')->assertDontSee('mp-quick-add-btn');
        $this->get('/products/'.$product->id)->assertOk()->assertSee('Chưa xác định tồn')->assertDontSee('Combo 2 món');
        $product->update(['unit_price' => '45000']);
        $this->assertSame('45000.00', $sku->refresh()->unit_price);
        $sku->update(['stock' => 2]);
        $this->get('/')->assertSee('mp-quick-add-btn')->assertSee('quoted_price');
        $sku->update(['stock' => 0]);
        $this->get('/')->assertSee('Hết hàng')->assertDontSee('mp-quick-add-btn');
        $sku->update(['stock' => 4, 'is_active' => false]);
        $this->get('/')->assertSee('Ngừng kinh doanh')->assertDontSee('mp-quick-add-btn');
    }

    public function test_multiple_skus_require_selection_and_have_real_price_filters(): void
    {
        $product = Product::factory()->create(['unit_price' => 20000, 'name' => 'Bình thử nghiệm']);
        $product->skus()->update(['stock' => 12]);
        $sku = $product->skus()->create(['code' => 'GREEN-2', 'label' => 'Xanh', 'unit_price' => 250000, 'stock' => 3]);
        $this->actingAs(User::factory()->create())->get('/?price=over_200&sort=price_desc')
            ->assertOk()->assertSee('20.000 – 250.000 VNĐ')->assertDontSee('mp-quick-add-btn');
        $this->get('/?q=green-2')->assertSee('Bình thử nghiệm');
        $this->get('/?price=50_200')->assertDontSee('Bình thử nghiệm');
        $this->get('/?price_min=200000&price_max=250000')
            ->assertOk()->assertSee('Bình thử nghiệm')->assertSee('data-price-range', false);
        $this->get('/?price_min=220000&price_max=100000')
            ->assertOk()->assertDontSee('Bình thử nghiệm');
        $this->get('/products/'.$product->id)->assertOk()->assertSee('Chọn quy cách để xem tồn')->assertSee('Xanh');
        $this->get('/products/'.$product->id.'?sku='.$sku->id)->assertOk()
            ->assertSee('name="sku_id" value="'.$sku->id.'"', false)->assertSee('250.000 VNĐ')->assertSee('Sắp hết · còn 3');
    }

    public function test_owner_records_inventory_and_stale_edit_cannot_overwrite_it(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $product = Product::factory()->create();
        $sku = $product->skus()->sole();
        $payload = ['unit_price' => 23000, 'is_active' => 1, 'stock' => 7, 'revision' => $sku->revision()];
        $this->actingAs($owner)->get('/admin/skus?status=unknown')->assertOk()->assertSee($sku->code);
        $url = '/admin/skus/'.$sku->id;
        $this->get($url.'/edit')->assertOk()->assertSee('Chưa có điều chỉnh');
        $this->patch($url, $payload)->assertSessionHasErrors('reason');
        $this->assertDatabaseCount('stock_movements', 0);
        $this->patch($url, $payload + ['reason' => 'Kiểm đếm'])->assertSessionHas('status');
        $this->assertDatabaseHas('stock_movements', ['sku_id' => $sku->id, 'stock_before' => null, 'stock_after' => 7, 'delta' => 7, 'user_id' => $owner->id]);
        $this->assertSame('23000.00', $product->refresh()->unit_price);
        $this->patch($url, ['stock' => 6, 'reason' => 'Thay đổi'] + $payload)->assertSessionHas('error');
        $this->assertSame(7, $sku->refresh()->stock);
        $this->patch($url, ['revision' => $sku->revision(), 'stock' => 0, 'reason' => 'Bán tại quầy'] + $payload)->assertSessionHas('status');
        $this->assertDatabaseHas('stock_movements', ['sku_id' => $sku->id, 'delta' => -7, 'stock_before' => 7, 'stock_after' => 0]);
        $this->get($url.'/edit')->assertOk()->assertSee('Bán tại quầy');
        $this->get('/admin/skus?status=out')->assertSee($sku->code);
    }

    public function test_create_variant_and_permissions(): void
    {
        $product = Product::factory()->create();
        $payload = ['product_id' => $product->id, 'code' => 'SMALL', 'label' => 'Nhỏ', 'attributes_text' => 'Cỡ: S', 'unit_price' => 123.45, 'is_active' => 1, 'stock' => 2, 'reason' => 'Kiểm kho'];
        $this->get('/admin/skus')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['is_owner' => false]))->post('/admin/skus', $payload)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_owner' => true]))->get('/admin/skus/create?product_id='.$product->id)->assertOk();
        $this->post('/admin/skus', $payload)->assertSessionHas('status');
        $this->assertSame(['Cỡ' => 'S'], Sku::whereCode('SMALL')->sole()->attributes_json);
        $this->post('/admin/skus', $payload)->assertSessionHasErrors('code');
        $this->post('/admin/skus', ['code' => 'BAD', 'stock' => -1] + $payload)->assertSessionHasErrors('stock');
        $this->get('/admin/skus?q=SMALL&status=low')->assertOk()->assertSee('Nhỏ');
        $this->assertDatabaseCount('skus', 2);

        $this->get(route('admin.skus.index'))
            ->assertOk()
            ->assertSee('data-category-picker', false)
            ->assertSee('data-server-col="status"', false)
            ->assertSee('data-server-range="price"', false);

        $this->get(route('admin.skus.index', ['code' => 'small']))
            ->assertOk()
            ->assertSee('SMALL')
            ->assertDontSee('Sửa SKU '.$product->stock_code);

        $this->get(route('admin.skus.index', ['price_max' => 500, 'sort' => 'price', 'dir' => 'desc']))
            ->assertOk()
            ->assertSee('SMALL')
            ->assertSee('data-server-sort="price" aria-sort="descending"', false);
    }
}
