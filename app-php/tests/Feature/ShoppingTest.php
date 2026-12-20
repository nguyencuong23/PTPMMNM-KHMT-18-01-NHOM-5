<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShoppingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*/recommend' => Http::response(['codes' => []])]);
    }

    public function test_product_page_uses_current_stock_and_hides_purchase_form_when_empty(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock_quantity' => 10]);
        $url = route('products.show', $product);
        $this->get($url)->assertOk()->assertSee('Sắp hết · còn 10')->assertSee('max="10"', false);

        $product->update(['stock_quantity' => 11]);
        $this->get($url)->assertOk()->assertSee('Còn 11 sp');

        $product->update(['stock_quantity' => 0]);
        $this->get($url)->assertOk()->assertSee('Hết hàng')->assertDontSee('id="pdp-add-form"', false);
    }

    public function test_dashboard_counts_only_non_cancelled_orders_by_local_month(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $this->actingAs($owner);
        $invoice = DB::table('invoices')->insertGetId(['invoice_no' => 'OLD', 'invoice_date' => now()]);
        DB::table('invoice_items')->insert([
            'invoice_id' => $invoice, 'stock_code' => 'X', 'quantity' => 1, 'unit_price' => 50,
        ]);
        $this->get('/admin')->assertOk()->assertViewHas('totalRevenueFormatted', '0 VNĐ');

        foreach (['approved', 'pending', 'rejected', null] as $i => $status) {
            $id = DB::table('orders')->insertGetId([
                'user_id' => $owner->id, 'order_code' => "TEST-$i", 'total_amount' => 10000,
                'ordered_at' => $i === 1 ? '2026-01-31 16:59:00' : '2026-01-31 17:00:00',
            ]);
            if ($status) {
                DB::table('order_cancellations')->insert(['order_id' => $id, 'status' => $status, 'reason' => 'Test']);
            }
        }

        User::factory()->create();
        $this->get('/admin')->assertOk()->assertViewHas('totalRevenueFormatted', '30.000 VNĐ')
            ->assertViewHas('userCount', 2)
            ->assertViewHas('revenueOrderCount', 3)
            ->assertViewHas('chartData', fn ($data) => $data['revenueLabels'] === ['T01/2026', 'T02/2026']
                && $data['revenueSeries'] === [10000.0, 20000.0]
                && $data['orderSeries'] === [1, 2]);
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
        $product = Product::factory()->create(['stock_quantity' => 999]);
        $buyer->cartItems()->create(['product_id' => $product->id, 'quantity' => 998]);
        $this->actingAs(User::factory()->create())->get('/cart')->assertSee('Giỏ hàng đang trống');
        $this->patch("/cart/$product->id", ['action' => 'remove'])->assertSessionHas('error');
        $this->actingAs($buyer)->patch("/cart/$product->id", ['action' => 'plus']);
        $this->post("/cart/$product->id")->assertSessionHas('error');
        $this->assertDatabaseHas('cart_items', ['user_id' => $buyer->id, 'quantity' => 999]);
        $this->patch("/cart/$product->id", ['action' => 'remove']);
        $this->assertDatabaseCount('cart_items', 0);
    }

    private function checkout()
    {
        return $this->post('/checkout', ['version' => $this->get('/cart')->viewData('version')]);
    }

    public function test_stale_cart_requires_confirmation_again(): void
    {
        $product = Product::factory()->create();
        $this->actingAs(User::factory()->create())->post("/cart/$product->id");
        $version = $this->get('/cart')->viewData('version');
        $this->patch("/cart/$product->id", ['action' => 'plus']);
        $this->post('/checkout', compact('version'))->assertRedirect('/cart')->assertSessionHas('error');
        $this->post('/checkout')->assertSessionHas('error');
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
        $this->post('/checkout')->assertSessionHas('error');
        $order = DB::table('orders')->sole();
        $this->assertEquals($buyer->id, $order->user_id);
        $product->update(['name' => 'Đã đổi tên']);
        foreach (['/my-orders', "/orders/$order->order_code"] as $url) {
            $this->get($url)->assertOk()->assertSee($name)->assertSee('18/12/2026 01:30');
        }
    }

    public function test_stock_is_checked_against_cart_and_rechecked_at_checkout(): void
    {
        $buyer = User::factory()->create();
        $product = Product::factory()->create(['stock_quantity' => 2]);
        $url = "/cart/$product->id";
        $this->actingAs($buyer)->post($url, ['quantity' => 0])->assertSessionHasErrors('quantity');
        $this->post($url, ['quantity' => 3])->assertSessionHas('error');
        $this->post($url, ['quantity' => 2]);
        $this->patchJson($url, ['action' => 'plus'])->assertJson(['ok' => false]);
        $this->assertSame(2, $product->refresh()->stock_quantity);
        $version = $this->get('/cart')->viewData('version');
        $product->update(['stock_quantity' => 1]);
        $this->post('/checkout', compact('version'))->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', ['quantity' => 2]);
        $this->assertSame(1, $product->refresh()->stock_quantity);
    }

    public function test_cancellation_requires_buyer_reason_and_one_admin_decision(): void
    {
        $buyer = User::factory()->create(['is_owner' => false]);
        $product = Product::factory()->create();
        $this->actingAs($buyer)->post("/cart/$product->id");
        $this->checkout();
        $order = DB::table('orders')->sole();
        $url = "/orders/$order->order_code/cancel";
        $this->assertSame(99, $product->refresh()->stock_quantity);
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
        $this->patch($review, ['decision' => 'approved'])->assertSessionHas('error');
        $this->assertSame(100, $product->refresh()->stock_quantity);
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
        $this->get('/cart')->assertSee('Tổng tiền 20.000 đ');
        $this->patch("/cart/$brush->id", ['action' => 'plus']);
        $this->get('/cart')->assertSee('Tổng tiền 40.000 đ');
        $this->post("/cart/$paste->id");
        $this->get('/cart')->assertSee('Tổng tiền 75.000 đ');
        $this->patch("/cart/$paste->id", ['action' => 'remove']);
        $this->get('/cart')->assertSee('Tổng tiền 40.000 đ')->assertDontSee('Kem đánh răng');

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
        $this->patch("/cart/$product->id", ['action' => 'plus']);
        $version = $this->get('/cart')->assertSee('Tổng tiền 43.000 đ')->viewData('version');
        $product->update(['unit_price' => '21000.50']);
        $this->post('/checkout', compact('version'))->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
        $this->checkout()->assertRedirect();
        $this->assertDatabaseHas('orders', ['total_amount' => 42001]);
        $this->assertDatabaseHas('order_items', ['quantity' => 2, 'unit_price' => 21000.50]);
    }

    public function test_unavailable_item_blocks_checkout_without_losing_cart(): void
    {
        $buyer = User::factory()->create();
        $this->actingAs($buyer);
        $this->post('/checkout')->assertSessionHas('error');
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
        $this->post('/checkout')->assertSessionHas('error');
        $this->assertDatabaseHas('cart_items', ['user_id' => $buyer->id, 'quantity' => 1]);
        $this->assertDatabaseCount('orders', 0);
        $this->get('/orders?code=invalid')->assertNotFound();
    }
}
