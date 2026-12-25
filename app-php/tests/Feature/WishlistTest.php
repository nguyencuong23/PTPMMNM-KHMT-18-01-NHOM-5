<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    private function createCustomer(string $suffix = '1'): User
    {
        return User::factory()->create([
            'username' => 'khach'.$suffix,
            'email' => 'khach'.$suffix.'@example.com',
            'is_owner' => false,
        ]);
    }

    private function createProductWithStock(string $code, string $name, string $price, int $stock = 10, bool $active = true): Product
    {
        $product = Product::create([
            'stock_code' => $code,
            'name' => $name,
            'unit_price' => $price,
            'is_active' => $active,
        ]);

        $product->skus()->where('is_primary', true)->update([
            'stock' => $stock,
            'is_active' => true,
        ]);

        return $product->fresh('skus');
    }

    public function test_guests_are_redirected_to_login_for_wishlist_routes(): void
    {
        $product = $this->createProductWithStock('WL-01', 'Bình nước giữ nhiệt', '120000');

        $this->get(route('wishlist.index'))->assertRedirect(route('login'));
        $this->post(route('wishlist.toggle', $product))->assertRedirect(route('login'));
        $this->delete(route('wishlist.destroy', $product))->assertRedirect(route('login'));
    }

    public function test_customer_can_toggle_wishlist_via_html_and_json_without_duplicates(): void
    {
        $user = $this->createCustomer();
        $product = $this->createProductWithStock('WL-02', 'Khăn mặt cotton', '35000');

        $this->actingAs($user)
            ->from(route('home'))
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'Đã lưu vào danh sách yêu thích.');

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
        $this->assertSame(1, Wishlist::count());

        $this->actingAs($user)
            ->postJson(route('wishlist.toggle', $product))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'saved' => false,
                'count' => 0,
                'product_id' => $product->id,
            ]);

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($user)
            ->postJson(route('wishlist.toggle', $product))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'saved' => true,
                'count' => 1,
            ]);

        $this->assertSame(1, Wishlist::count());
    }

    public function test_cannot_add_hidden_or_missing_product_to_wishlist(): void
    {
        $user = $this->createCustomer();
        $hidden = $this->createProductWithStock('WL-HIDE', 'Món đã ẩn', '50000', 5, false);

        $this->actingAs($user)
            ->postJson(route('wishlist.toggle', $hidden))
            ->assertStatus(404)
            ->assertJson(['ok' => false]);

        $this->actingAs($user)
            ->postJson(route('wishlist.toggle', 999999))
            ->assertStatus(404)
            ->assertJson(['ok' => false]);

        $this->assertSame(0, Wishlist::count());
    }

    public function test_wishlist_page_syncs_hidden_out_of_stock_and_multi_sku_states(): void
    {
        $user = $this->createCustomer();
        $sellable = $this->createProductWithStock('WL-OK', 'Nước rửa tay', '45000', 8, true);
        $outOfStock = $this->createProductWithStock('WL-OUT', 'Xà phòng hết hàng', '25000', 0, true);
        $hiddenLater = $this->createProductWithStock('WL-STOP', 'Đèn bàn ngừng bán', '180000', 5, true);
        $multiSku = $this->createProductWithStock('WL-MULTI', 'Cốc sứ nhiều mẫu', '60000', 5, true);
        Sku::create([
            'product_id' => $multiSku->id,
            'code' => 'WL-MULTI-B',
            'label' => 'Màu xanh',
            'unit_price' => '65000',
            'stock' => 4,
            'is_active' => true,
            'is_primary' => false,
        ]);

        foreach ([$sellable, $outOfStock, $hiddenLater, $multiSku] as $p) {
            Wishlist::create(['user_id' => $user->id, 'product_id' => $p->id]);
        }

        // Admin hides one product after customer saved it
        $hiddenLater->update(['is_active' => false]);

        $response = $this->actingAs($user)->get(route('wishlist.index'));
        $response->assertOk();
        $response->assertSee('Sản phẩm yêu thích');
        $response->assertSee('4 sản phẩm');
        $response->assertSee('Nước rửa tay');
        $response->assertSee('Thêm vào giỏ');
        $response->assertSee('Chọn quy cách');
        $response->assertSee('Tạm hết hàng');
        $response->assertSee('Ngừng bán');
        $response->assertSee('Đã ngừng bán');

        // Customer can still remove a hidden product from wishlist
        $this->actingAs($user)
            ->delete(route('wishlist.destroy', $hiddenLater))
            ->assertRedirect(route('wishlist.index'))
            ->assertSessionHas('status', 'Đã bỏ sản phẩm khỏi danh sách yêu thích.');

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $user->id,
            'product_id' => $hiddenLater->id,
        ]);
    }

    public function test_customer_can_add_single_sku_product_to_cart_directly_from_wishlist(): void
    {
        $user = $this->createCustomer();
        $product = $this->createProductWithStock('WL-BUY', 'Bàn chải mềm', '28000', 6, true);
        $sku = $product->skus->first();
        Wishlist::create(['user_id' => $user->id, 'product_id' => $product->id]);

        $this->actingAs($user)
            ->from(route('wishlist.index'))
            ->post(route('cart.add', $product), [
                'sku_id' => $sku->id,
                'quantity' => 1,
                'quoted_price' => $sku->unit_price,
            ])
            ->assertRedirect(route('wishlist.index'))
            ->assertSessionHas('status', 'Đã thêm sản phẩm vào giỏ.');

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'quantity' => 1,
        ]);
    }

    public function test_customer_cannot_delete_another_users_wishlist_item(): void
    {
        $alice = $this->createCustomer('a');
        $bob = $this->createCustomer('b');
        $product = $this->createProductWithStock('WL-PRIV', 'Hộp đựng đồ', '95000', 3, true);

        Wishlist::create(['user_id' => $alice->id, 'product_id' => $product->id]);

        $this->actingAs($bob)
            ->delete(route('wishlist.destroy', $product))
            ->assertRedirect(route('wishlist.index'));

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $alice->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_wishlist_pagination_and_out_of_range_page_redirect(): void
    {
        $user = $this->createCustomer();
        for ($i = 1; $i <= 13; $i++) {
            $product = $this->createProductWithStock('WLP-'.$i, 'Sản phẩm yêu thích '.$i, '30000', 5, true);
            Wishlist::create(['user_id' => $user->id, 'product_id' => $product->id]);
        }

        $this->actingAs($user)
            ->get(route('wishlist.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Sản phẩm yêu thích 1');

        $this->actingAs($user)
            ->get(route('wishlist.index', ['page' => 99]))
            ->assertRedirect(route('wishlist.index', ['page' => 2]));

        $this->actingAs($user)
            ->get(route('wishlist.index', ['page' => 'abc']))
            ->assertRedirect(route('wishlist.index'));
    }

    public function test_homepage_and_product_detail_display_wishlist_controls_and_badge(): void
    {
        $user = $this->createCustomer();
        $product = $this->createProductWithStock('WL-UI', 'Cốc thủy tinh', '55000', 5, true);
        Wishlist::create(['user_id' => $user->id, 'product_id' => $product->id]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-wishlist-badge', false)
            ->assertSee('aria-pressed="true"', false);

        $this->actingAs($user)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Đã lưu yêu thích')
            ->assertSee('data-wishlist-form="'.$product->id.'"', false);
    }
}
