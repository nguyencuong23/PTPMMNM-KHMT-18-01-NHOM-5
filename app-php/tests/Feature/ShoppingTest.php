<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShoppingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        new Product;
        Product::created(function ($product) {
            $product->skus()->update(['stock' => 999]);
        });
        DB::table('shipping_methods')->insert(['name' => 'Giao hàng', 'province' => 'Hà Nội', 'fee' => 0, 'is_active' => true]);
        Http::fake(['*/recommend' => Http::response(['codes' => []])]);
    }

    public function test_guests_cannot_use_carts_or_place_orders(): void
    {
        $this->get('/cart')->assertRedirect('/login');
        $this->post('/cart/1')->assertRedirect('/login');
        $this->patch('/cart/1', ['action' => 'plus'])->assertRedirect('/login');
        $this->withSession(['cart' => [1 => 2]])->post('/checkout')->assertRedirect('/login');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 0);
        $owner = collect(DB::getSchemaBuilder()->getColumns('orders'))->firstWhere('name', 'user_id');
        $this->assertFalse($owner['nullable']);
    }

    public function test_cart_is_private_and_a_whole_line_can_be_removed_at_the_limit(): void
    {
        $buyer = User::factory()->create();
        $product = Product::factory()->create();
        $buyer->cartItems()->create(['product_id' => $product->id, 'sku_id' => $product->skus()->first()->id, 'quantity' => 998]);
        $this->actingAs(User::factory()->create())->get('/cart')->assertSee('Giỏ hàng đang trống');
        $this->patch("/cart/$product->id", ['action' => 'remove'])->assertSessionHas('error');
        $this->actingAs($buyer)->patch("/cart/$product->id", ['action' => 'plus']);
        $this->post("/cart/$product->id")->assertSessionHas('error');
        $this->assertDatabaseHas('cart_items', ['user_id' => $buyer->id, 'quantity' => 999]);
        $this->patch("/cart/$product->id", ['action' => 'remove']);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_cart_pages_keep_totals_and_recover_from_an_empty_last_page(): void
    {
        $buyer = User::factory()->create();
        foreach (Product::factory()->count(11)->create() as $product) {
            $buyer->cartItems()->create([
                'product_id' => $product->id, 'sku_id' => $product->skus()->first()->id, 'quantity' => 2,
            ]);
        }
        $first = $this->actingAs($buyer)->get('/cart')->assertOk();
        $second = $this->get('/cart?page=2')->assertOk();
        $this->assertCount(10, $first->viewData('items'));
        $this->assertCount(1, $second->viewData('items'));
        $this->assertSame(22, $second->viewData('totalQty'));

        $this->assertSame($first->viewData('total'), $second->viewData('total'));
        $this->assertSame($first->viewData('version'), $second->viewData('version'));
        $this->assertSame(\App\Cart::price($buyer)['version'], $second->viewData('version'));
        $last = $second->viewData('items')[0];
        $this->assertNotContains($last['lineId'], array_column($first->viewData('items'), 'lineId'));
        $buyer->cartItems()->whereKey($last['lineId'])->delete();
        $this->get('/cart?page=2')->assertRedirect('/cart?page=1');
    }

    public function test_cart_pages_keep_a_selection_and_checkout_only_its_lines(): void
    {
        $buyer = User::factory()->create();
        foreach (Product::factory()->count(11)->create() as $product) {
            $buyer->cartItems()->create([
                'product_id' => $product->id, 'sku_id' => $product->skus()->first()->id, 'quantity' => 2,
            ]);
        }
        $first = $this->actingAs($buyer)->get('/cart')->assertOk();
        $second = $this->get('/cart?page=2')->assertOk();
        $this->assertCount(10, $first->viewData('items'));
        $this->assertCount(1, $second->viewData('items'));
        $this->assertSame(22, $second->viewData('totalQty'));
        $firstId = $first->viewData('items')[0]['lineId'];
        $secondId = $second->viewData('items')[0]['lineId'];
        $this->post('/cart/selection', ['line' => $firstId, 'checked' => 1, 'page' => 1])->assertRedirect();
        $this->post('/cart/selection', ['line' => $secondId, 'checked' => 1, 'page' => 2])->assertRedirect();
        $this->get('/cart?page=2')->assertViewHas('selection', fn ($selection) => $selection['quantity'] === 4);
        $this->post('/cart/selection', ['line' => $firstId, 'page' => 1])->assertRedirect();
        $this->get('/cart?page=2')->assertViewHas('selection', fn ($selection) => $selection['quantity'] === 2);
        $this->post('/cart/selection', ['line' => $firstId, 'checked' => 1, 'page' => 1])->assertRedirect();
        $priced = $this->get('/checkout?selected=1')->assertOk()->viewData('priced');
        $this->assertSame([$firstId, $secondId], array_column($priced['items'], 'lineId'));
        $this->checkout($priced['version'], ['lines' => [$firstId, $secondId]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseCount('cart_items', 9);
        $this->get('/cart?page=2')->assertRedirect('/cart?page=1');
    }

    private function selectCartProduct(Product $product): void
    {
        $line = DB::table('cart_items')->where('product_id', $product->id)->sole();
        $this->post('/cart/selection', ['line' => $line->id, 'checked' => 1, 'page' => 1])->assertRedirect();
    }

    private function checkout(?string $version = null, array $extra = [])
    {
        return $this->post('/checkout', $extra + [
            'version' => $version ?? $this->get('/cart')->viewData('version'),
            'checkout_key' => (string) Str::uuid(), 'recipient_name' => 'Người nhận',
            'phone' => '0901234567', 'province' => 'Hà Nội', 'ward' => 'Phường Ba Đình', 'address' => 'Số 1',
            'shipping_method_id' => 1, 'quoted_fee' => 0, 'payment_method' => 'cod',
        ]);
    }

    public function test_stale_cart_requires_confirmation_again(): void
    {
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->create())->post("/cart/$product->id");
        $version = $this->get('/cart')->viewData('version');
        $this->patch("/cart/$product->id", ['action' => 'plus']);
        $this->checkout($version)->assertSessionHasErrors('version');
        $this->post('/checkout')->assertSessionHasErrors('version');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', ['quantity' => 2]);
    }

    public function test_checkout_consumes_cart_once_and_preserves_name_and_local_time(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17)->setTime(18, 30));
        $buyer = User::factory()->create();
        $name = 'Bộ làm chim nhỏ bằng giấy';
        $product = Product::factory()->create(['name' => $name]);
        $this->actingAs($buyer)->post("/cart/$product->id");
        $this->checkout()->assertRedirect();
        $this->checkout()->assertSessionHasErrors('version');
        $order = DB::table('orders')->sole();
        $this->assertEquals($buyer->id, $order->user_id);
        $product->update(['name' => 'Đã đổi tên']);
        foreach (['/my-orders', "/orders/$order->order_code"] as $url) {
            $this->get($url)->assertOk()->assertSee($name)->assertSee('18/12/2026 01:30');
        }
    }

    public function test_cancellation_requires_buyer_reason_and_one_admin_decision(): void
    {
        $buyer = User::factory()->create(['is_owner' => false]);
        $product = Product::factory()->create();
        $this->actingAs($buyer)->post("/cart/$product->id");
        $this->checkout();
        $order = DB::table('orders')->sole();
        $url = "/orders/$order->order_code/cancel";
        $review = "/admin/cancellations/$order->id";
        $data = ['reason' => 'Đặt nhầm'];
        $this->post($url, ['reason' => '   '])->assertSessionHasErrors('reason');
        $this->actingAs(User::factory()->create())->post($url, $data)->assertNotFound();
        $this->actingAs($buyer)->post($url, $data)->assertRedirect("/orders/$order->order_code");
        $this->post($url, $data)->assertSessionHas('error');
        $this->patch($review, ['decision' => 'approved'])->assertForbidden();
        $this->assertDatabaseHas('order_cancellations', ['status' => 'pending']);
        $admin = User::factory()->create(['is_owner' => true]);
        $this->actingAs($admin)->get('/admin/cancellations')->assertOk()->assertSee('Đặt nhầm')
            ->assertSee('Gửi lúc '.now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'));
        $this->patch($review, ['decision' => 'approved'])->assertSessionHas('status');
        $this->patch($review, ['decision' => 'rejected'])->assertSessionHas('error');
        $this->assertDatabaseHas('order_cancellations', ['status' => 'approved', 'reviewed_by' => $admin->id]);
        $this->actingAs($buyer)->get('/my-orders')->assertSee('Đã hủy');
    }

    public function test_order_history_is_private_and_paginated(): void
    {
        $this->get('/my-orders')->assertRedirect(route('login'));
        $buyer = User::factory()->create();
        $this->actingAs($buyer);
        $product = Product::factory()->create(['name' => 'Bàn chải mềm']);
        for ($i = 0; $i < 6; $i++) {
            $this->post("/cart/$product->id");
            $this->checkout()->assertRedirect();
        }
        $codes = DB::table('orders')->orderByDesc('id')->pluck('order_code');
        $this->get('/my-orders')->assertOk()->assertSee('Bàn chải mềm')
            ->assertSeeInOrder($codes->take(5)->all())->assertDontSee($codes->last());
        $this->get('/my-orders?page=999')->assertRedirect('/my-orders?page=2');
        $this->get('/my-orders?page=2')->assertSee($codes->last());
        $this->actingAs(User::factory()->create());
        $this->get('/my-orders?page=999')->assertRedirect('/my-orders');
        $this->get('/my-orders')->assertDontSee($codes->first())->assertSee('Bạn chưa có đơn mua nào.');
    }

    public function test_cart_and_receipt_keep_the_confirmed_price(): void
    {
        $buyer = User::factory()->create();
        $this->actingAs($buyer);
        $brush = Product::factory()->create(['name' => 'Bàn chải', 'unit_price' => 20000]);
        $paste = Product::factory()->create(['name' => 'Kem đánh răng', 'unit_price' => 35000]);
        $this->get('/')->assertSee(route('products.show', $brush));
        $this->get("/products/$brush->id")->assertSee('Bàn chải')->assertSee('20.000 VNĐ');
        $this->post("/cart/$brush->id")->assertRedirect("/products/$brush->id")->assertSessionHas('status');
        $this->flushSession();
        $this->selectCartProduct($brush);
        $this->get('/cart')->assertSee('Tạm tính 20.000 đ');
        $this->patch("/cart/$brush->id", ['action' => 'plus']);
        $this->get('/cart')->assertSee('Tạm tính 40.000 đ');
        $this->post("/cart/$paste->id");
        $this->selectCartProduct($paste);
        $this->get('/cart')->assertSee('Tạm tính 75.000 đ');
        $this->patch("/cart/$paste->id", ['action' => 'remove']);
        $this->get('/cart')->assertSee('Tạm tính 40.000 đ')->assertDontSee('Kem đánh răng');

        $response = $this->checkout();
        $this->assertDatabaseCount('cart_items', 0);
        $order = DB::table('orders')->sole();
        $response->assertRedirect("/orders/$order->order_code");
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('order_items', ['product_id' => $brush->id, 'stock_code' => $brush->stock_code, 'quantity' => 2, 'unit_price' => 20000]);
        $brush->update(['unit_price' => 99999, 'is_active' => false]);
        $this->get('/cart')->assertDontSee('Tra cứu đơn hàng');
        $this->get('/admin/orders')->assertForbidden();
        $this->get("/orders/$order->order_code")->assertOk()->assertSee($order->order_code)
            ->assertSee('Bàn chải')->assertSeeInOrder(['2 × 20.000 đ', '40.000 đ', 'Tổng tiền', '40.000 đ']);
    }

    public function test_only_owner_can_look_up_other_orders(): void
    {
        $buyer = User::factory()->create();
        $this->actingAs($buyer);
        $product = Product::factory()->create();
        $this->post("/cart/$product->id");
        $this->checkout();
        $code = DB::table('orders')->value('order_code');
        $this->flushSession();
        $this->get("/orders/$code")->assertOk();
        $this->get("/my-orders?code=$code")->assertRedirect("/orders/$code");
        $this->actingAs(User::factory()->create(['is_owner' => false]));
        $this->get("/admin/orders?code=$code")->assertForbidden();
        $this->get("/orders/$code")->assertNotFound();
        $this->get("/my-orders?code=$code")->assertSessionHas('error');
        $this->actingAs(User::factory()->create(['is_owner' => true]));
        $this->get("/admin/orders?code=$code")->assertRedirect("/orders/$code");
        $this->get("/orders/$code")->assertOk();
        $this->get('/admin/orders?code=invalid')->assertSessionHas('error');
    }

    public function test_price_is_read_again_on_update_and_at_confirmation(): void
    {
        $buyer = User::factory()->create();
        $this->actingAs($buyer);
        $product = Product::factory()->create(['unit_price' => 20000]);
        $this->post("/cart/$product->id");
        $product->update(['unit_price' => 21500]);
        $this->patch("/cart/$product->id", ['action' => 'accept', 'version' => $this->get('/cart')->viewData('version')]);
        $this->patch("/cart/$product->id", ['action' => 'plus']);
        $this->selectCartProduct($product);
        $version = $this->get('/cart')->assertSee('Tạm tính 43.000 đ')->viewData('version');
        $product->update(['unit_price' => '21000.50']);
        $this->checkout($version)->assertSessionHasErrors('version');
        $this->patch("/cart/$product->id", ['action' => 'accept', 'version' => $this->get('/cart')->viewData('version')]);
        $this->assertDatabaseCount('orders', 0);
        $this->checkout()->assertRedirect();
        $this->assertDatabaseHas('orders', ['total_amount' => 42001]);
        $this->assertDatabaseHas('order_items', ['quantity' => 2, 'unit_price' => 21000.50]);
    }

    public function test_unavailable_item_blocks_checkout_without_losing_cart(): void
    {
        $buyer = User::factory()->create();
        $this->actingAs($buyer);
        $this->checkout()->assertSessionHasErrors('version');
        $product = Product::factory()->create();
        $this->post("/cart/$product->id");
        $this->post("/cart/$product->id");
        $this->assertDatabaseHas('cart_items', ['user_id' => $buyer->id, 'quantity' => 2]);
        $this->patch("/cart/$product->id", ['action' => 'minus']);
        $this->assertDatabaseHas('cart_items', ['user_id' => $buyer->id, 'quantity' => 1]);
        $product->update(['is_active' => false]);
        $this->get("/products/$product->id")->assertNotFound();
        $this->post("/cart/$product->id")->assertSessionHas('error');
        $this->patch("/cart/$product->id", ['action' => 'plus'])->assertRedirect('/cart')->assertSessionHas('error');
        $this->checkout()->assertSessionHasErrors('version');
        $this->assertDatabaseHas('cart_items', ['user_id' => $buyer->id, 'quantity' => 1]);
        $this->assertDatabaseCount('orders', 0);
        $this->get('/orders?code=invalid')->assertNotFound();
    }

    public function test_sku_lines_merge_only_within_stock_and_same_product(): void
    {
        $p = Product::factory()->create();
        $a = $p->skus()->sole();
        $b = $p->skus()->create(['code' => 'B', 'stock' => 0, 'unit_price' => 100]);
        $foreign = Product::factory()->create()->skus()->sole();
        $url = "/cart/$p->id";
        $this->actingAs(User::factory()->create());
        foreach ([$foreign, $b] as $bad) {
            $this->post($url, ['sku_id' => $bad->id])->assertSessionHas('error');
        }
        $b->update(['stock' => 3]);
        $this->post($url, ['sku_id' => $b->id, 'quoted_price' => 1])->assertSessionHas('error');
        $this->assertDatabaseCount('cart_items', 0);
        foreach ([$a, $a, $b] as $sku) {
            $this->post($url, ['sku_id' => $sku->id])->assertSessionHas('status');
        }
        $this->assertDatabaseCount('cart_items', 2);
        $this->patchJson($url, ['sku_id' => $b->id, 'action' => 'plus'])->assertJsonPath('quantity', 2);
        $this->assertDatabaseHas('cart_items', ['sku_id' => $a->id, 'quantity' => 2]);
        $switch = ['sku_id' => $a->id, 'target_sku_id' => $b->id, 'action' => 'switch'];
        $this->patch($url, $switch)->assertSessionHas('error');
        $this->assertDatabaseCount('cart_items', 2);
        $this->patch($url, ['sku_id' => $a->id, 'action' => 'minus']);
        $this->patch($url, $switch);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', ['sku_id' => $b->id, 'quantity' => 3]);
    }

    public function test_buy_now_checks_out_only_selected_item_without_touching_cart(): void
    {
        $user = User::factory()->create();
        $inCart = Product::factory()->create(['name' => 'Sản phẩm trong giỏ', 'unit_price' => 15000]);
        $buyNow = Product::factory()->create(['name' => 'Sản phẩm mua ngay', 'unit_price' => 25000]);
        $buyNowSku = $buyNow->skus()->sole();

        $this->actingAs($user)
            ->post(route('cart.add', $inCart), ['quantity' => 1]);

        $this->post(route('cart.add', $buyNow), [
            'sku_id' => $buyNowSku->id,
            'quoted_price' => $buyNowSku->unit_price,
            'quantity' => 2,
            'buy_now' => '1',
        ])->assertRedirect(route('checkout.create', ['mode' => 'buy_now']));

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', ['user_id' => $user->id, 'product_id' => $inCart->id, 'quantity' => 1]);

        $checkout = $this->get(route('checkout.create', ['mode' => 'buy_now']))
            ->assertOk()
            ->assertSee('Sản phẩm mua ngay')
            ->assertSee('Quay lại sản phẩm')
            ->assertDontSee('Quay lại giỏ hàng');

        $priced = $checkout->viewData('priced');
        $this->assertSame([$buyNow->id], array_column($priced['items'], 'id'));
        $version = $priced['version'];

        $response = $this->post('/checkout', [
            'checkout_mode' => 'buy_now',
            'version' => $version,
            'checkout_key' => (string) Str::uuid(),
            'recipient_name' => 'Người nhận',
            'phone' => '0901234567',
            'province' => 'Hà Nội',
            'ward' => 'Phường Ba Đình',
            'address' => 'Số 1',
            'shipping_method_id' => 1,
            'quoted_fee' => 0,
            'payment_method' => 'cod',
        ]);

        $order = DB::table('orders')->sole();
        $response->assertRedirect(route('orders.show', $order->order_code));
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $buyNow->id,
            'sku_id' => $buyNowSku->id,
            'quantity' => 2,
        ]);
        $this->assertDatabaseHas('skus', ['id' => $buyNowSku->id, 'stock' => 997]);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', ['user_id' => $user->id, 'product_id' => $inCart->id, 'quantity' => 1]);
    }

    public function test_buy_now_rejects_price_change_and_handles_missing_session_idempotently(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['unit_price' => 25000]);
        $sku = $product->skus()->sole();

        $this->actingAs($user)
            ->get(route('checkout.create', ['mode' => 'buy_now']))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');

        $this->post(route('cart.add', $product), [
            'sku_id' => $sku->id,
            'quoted_price' => $sku->unit_price,
            'quantity' => 1,
            'buy_now' => '1',
        ])->assertRedirect(route('checkout.create', ['mode' => 'buy_now']));

        $version = $this->get(route('checkout.create', ['mode' => 'buy_now']))
            ->assertOk()
            ->viewData('priced')['version'];

        $sku->update(['unit_price' => 30000]);
        $payload = [
            'checkout_mode' => 'buy_now',
            'version' => $version,
            'checkout_key' => (string) Str::uuid(),
            'recipient_name' => 'Người nhận',
            'phone' => '0901234567',
            'province' => 'Hà Nội',
            'ward' => 'Phường Ba Đình',
            'address' => 'Số 1',
            'shipping_method_id' => 1,
            'quoted_fee' => 0,
            'payment_method' => 'cod',
        ];

        $this->post('/checkout', $payload)->assertSessionHasErrors('version');
        $this->assertDatabaseCount('orders', 0);

        $this->post(route('cart.add', $product), [
            'sku_id' => $sku->id,
            'quoted_price' => '30000.00',
            'quantity' => 1,
            'buy_now' => '1',
        ]);
        $payload['version'] = $this->get(route('checkout.create', ['mode' => 'buy_now']))->viewData('priced')['version'];

        $this->post('/checkout', $payload)->assertRedirect();
        $order = DB::table('orders')->sole();
        $this->assertNull(session('buy_now'));

        // Retry with the same checkout_key after buy_now session was cleared.
        $this->post('/checkout', $payload)->assertRedirect(route('orders.show', $order->order_code));
        $this->assertDatabaseCount('orders', 1);
    }
}
