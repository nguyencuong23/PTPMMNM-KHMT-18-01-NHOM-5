<?php

namespace Tests\Feature;

use App\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private int $skuId;

    private int $productId;

    private array $data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buyer = User::factory()->create();
        $product = Product::factory()->create(['is_active' => true]);
        $this->productId = $product->id;
        $this->skuId = DB::table('skus')->insertGetId([
            'product_id' => $product->id, 'code' => 'TEST-CHECKOUT', 'label' => 'Hộp',
            'unit_price' => '1200.50', 'stock' => 2, 'is_active' => true,
        ]);
        $method = DB::table('shipping_methods')->insertGetId([
            'name' => 'Giao tại nhà', 'province' => 'Đà Nẵng', 'ward' => 'Phường Hải Châu',
            'fee' => '2050.25', 'is_active' => true,
        ]);
        $this->addLine($this->buyer);
        $this->actingAs($this->buyer);
        $this->data = [
            'recipient_name' => 'Người nhận thử', 'phone' => '0901234567', 'address' => '12 Ngõ thử',
            'province' => 'Đà Nẵng', 'ward' => 'Phường Hải Châu', 'note' => 'Gọi trước khi giao.',
            'shipping_method_id' => $method, 'payment_method' => 'cod', 'quoted_fee' => '2050.25',
            'checkout_key' => (string) Str::uuid(), 'version' => Cart::price($this->buyer)['version'],
        ];
    }

    private function addLine(User $buyer): void
    {
        DB::table('cart_items')->insert(['user_id' => $buyer->id, 'product_id' => $this->productId, 'sku_id' => $this->skuId, 'quoted_price' => '1200.50', 'quantity' => 2]);
    }

    public function test_checkout_replay_returns_same_receipt_and_only_deducts_stock_once(): void
    {
        $this->get('/checkout')->assertOk()->assertSee('Thông tin nhận hàng');
        $this->post('/checkout', $this->data)->assertSessionHasNoErrors();
        $order = DB::table('orders')->sole();
        $this->post('/checkout', $this->data)->assertRedirect('/orders/'.$order->order_code);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('order_events', 1);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseHas('orders', ['total_amount' => '4451.25', 'payment_status' => 'unpaid', 'recipient_name' => $this->data['recipient_name']]);
        $this->assertDatabaseHas('skus', ['id' => $this->skuId, 'stock' => 0]);
        $this->assertDatabaseHas('order_items', ['sku_id' => $this->skuId, 'stock_code' => 'TEST-CHECKOUT', 'variant_label' => 'Hộp']);
    }

    public function test_last_stock_sold_to_one_buyer_cannot_be_reused_by_another(): void
    {
        $other = User::factory()->create();
        $this->addLine($other);
        $second = array_replace($this->data, ['version' => Cart::price($other)['version']]);
        $this->post('/checkout', $this->data)->assertSessionHasNoErrors();
        $this->actingAs($other)->post('/checkout', $second)->assertSessionHasErrors('version');
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('cart_items', ['user_id' => $other->id, 'quantity' => 2]);
    }

    public function test_invalid_shipping_stale_fee_or_invalid_contact_preserves_cart_and_stock(): void
    {
        foreach ([
            ['ward', 'Phường Hải Vân', 'shipping_method_id'], ['quoted_fee', '0', 'shipping_method_id'],
            ['address', '', 'address'], ['phone', 'letters', 'phone'], ['payment_method', 'credit', 'payment_method'],
            ['version', str_repeat('0', 64), 'version'],
        ] as [$field, $value, $error]) {
            $this->post('/checkout', array_replace($this->data, [$field => $value]))->assertSessionHasErrors($error);
        }
        DB::table('shipping_methods')->update(['is_active' => false]);
        $this->post('/checkout', $this->data)->assertSessionHasErrors('shipping_method_id');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('skus', ['id' => $this->skuId, 'stock' => 2]);
    }

    public function test_stock_change_and_stale_tab_require_review_even_when_quantity_is_available(): void
    {
        DB::table('skus')->where('id', $this->skuId)->update(['stock' => 3]);
        $this->patch('/cart/'.$this->productId, [
            'action' => 'minus', 'version' => $this->data['version'], 'sku_id' => $this->skuId,
        ])->assertSessionHas('error');
        $this->post('/checkout', $this->data)->assertSessionHasErrors('version');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', ['sku_id' => $this->skuId, 'quantity' => 2]);
    }

    public function test_recommender_outage_does_not_block_order(): void
    {
        Http::fake(['*/recommend' => Http::failedConnection()]);
        $this->get('/cart')->assertSee('Tạm thời chưa lấy được gợi ý');
        $this->post('/checkout', $this->data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_error_persisting_order_event_rolls_back_order_stock_and_cart(): void
    {
        DB::statement("CREATE TRIGGER simulate_event_failure BEFORE INSERT ON order_events BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        $this->post('/checkout', $this->data)->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('skus', ['id' => $this->skuId, 'stock' => 2]);
    }

    public function test_legacy_city_prefix_applies_to_all_wards_of_that_city_only(): void
    {
        DB::table('shipping_methods')->update(['province' => 'Thành phố Đà Nẵng', 'ward' => null]);
        $this->get('/checkout')->assertViewHas('methods', fn ($methods) => $methods->sole()->province === 'Đà Nẵng');
        $this->post('/checkout', array_replace($this->data, ['ward' => 'Phường Ba Đình']))->assertSessionHasErrors('ward');
        $this->post('/checkout', array_replace($this->data, ['province' => 'Hà Nội', 'ward' => 'Phường Ba Đình']))
            ->assertSessionHasErrors('shipping_method_id');
        $this->post('/checkout', $this->data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', ['province' => 'Đà Nẵng', 'ward' => 'Phường Hải Châu']);
    }

    public function test_owner_can_configure_or_suspend_a_region_and_invalid_fee_is_rejected(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $this->actingAs($owner)->get('/admin/shipping')->assertOk();
        $fields = ['name' => 'Nội thành', 'province' => 'Thành phố Đà Nẵng', 'ward' => '', 'fee' => '11.25', 'is_active' => 1];
        $this->post('/admin/shipping', array_replace($fields, ['fee' => '-1']))->assertSessionHasErrors('fee');
        $this->post('/admin/shipping', array_replace($fields, ['province' => 'Vùng lạ']))->assertSessionHasErrors('province');
        $this->post('/admin/shipping', array_replace($fields, ['ward' => 'Phường Ba Đình']))->assertSessionHasErrors('ward');
        $this->post('/admin/shipping', $fields)->assertRedirect('/admin/shipping');
        $id = DB::table('shipping_methods')->where('name', 'Nội thành')->value('id');
        $this->assertDatabaseHas('shipping_methods', ['id' => $id, 'province' => 'Đà Nẵng', 'ward' => null, 'fee' => 11.25]);
        $this->patch('/admin/shipping/'.$id, array_replace($fields, ['is_active' => 0]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('shipping_methods', ['id' => $id, 'is_active' => 0]);
    }
}
