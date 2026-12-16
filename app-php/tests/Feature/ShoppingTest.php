<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShoppingTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancellation_requires_buyer_reason_and_one_admin_decision(): void
    {
        $buyer = \App\Models\User::factory()->create(['is_owner' => false]);
        $product = Product::factory()->create();
        $this->actingAs($buyer)->post("/cart/$product->id");
        $this->post('/checkout');
        $order = DB::table('orders')->sole();
        $url = "/orders/$order->order_code/cancel";
        $review = "/admin/cancellations/$order->id";
        $data = ['reason' => 'Đặt nhầm'];
        $this->post($url, ['reason' => '   '])->assertSessionHasErrors('reason');
        $this->actingAs(\App\Models\User::factory()->create())->post($url, $data)->assertNotFound();
        $this->actingAs($buyer)->post($url, $data)->assertRedirect("/orders/$order->order_code");
        $this->post($url, $data)->assertSessionHas('error');
        $this->patch($review, ['decision' => 'approved'])->assertForbidden();
        $this->assertDatabaseHas('order_cancellations', ['status' => 'pending']);
        $admin = \App\Models\User::factory()->create(['is_owner' => true]);
        $this->actingAs($admin)->get('/admin/cancellations')->assertOk()->assertSee('Đặt nhầm');
        $this->patch($review, ['decision' => 'approved'])->assertSessionHas('status');
        $this->patch($review, ['decision' => 'rejected'])->assertSessionHas('error');
        $this->assertDatabaseHas('order_cancellations', ['status' => 'approved', 'reviewed_by' => $admin->id]);
        $this->actingAs($buyer)->get('/my-orders')->assertSee('Đã hủy');
    }

    public function test_order_history_is_private_and_paginated(): void
    {
        $this->get('/my-orders')->assertRedirect(route('login'));
        $buyer = \App\Models\User::factory()->create();
        $this->actingAs($buyer);
        $product = Product::factory()->create(['name' => 'Bàn chải mềm']);
        for ($i = 0; $i < 6; $i++) {
            $this->post("/cart/$product->id");
            $this->post('/checkout')->assertRedirect();
        }
        $codes = DB::table('orders')->orderByDesc('id')->pluck('order_code');
        $this->get('/my-orders')->assertOk()->assertSee('Bàn chải mềm')
            ->assertSeeInOrder($codes->take(5)->all())->assertDontSee($codes->last());
        $this->get('/my-orders?page=2')->assertSee($codes->last());
        $this->actingAs(\App\Models\User::factory()->create());
        $this->get('/my-orders')->assertDontSee($codes->first())->assertSee('Bạn chưa có đơn mua nào.');
    }

    public function test_signed_in_checkout_with_legacy_order_tables(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        (require database_path('migrations/2026_12_15_000000_create_cart_items_orders_and_order_items_tables.php'))->down();

        $this->actingAs(\App\Models\User::factory()->create(['is_owner' => false]));
        $product = Product::factory()->create(['unit_price' => 20000]);
        $this->post("/cart/$product->id");
        $this->patch("/cart/$product->id", ['action' => 'plus']);
        $response = $this->post('/checkout')->assertSessionMissing('cart');
        $order = DB::table('orders')->sole();
        $response->assertRedirect("/orders/$order->code");
        $this->assertEquals(40000, $order->total);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'quantity' => 2, 'unit_price' => 20000]);
        $this->get("/orders/$order->code")->assertOk()->assertSee('2 × 20.000 đ');
        $this->actingAs(\App\Models\User::factory()->create(['is_owner' => false]));
        $this->get("/orders/$order->code")->assertNotFound();
        $this->actingAs(\App\Models\User::factory()->create(['is_owner' => true]));
        $this->get("/admin/orders?code=$order->code")->assertRedirect("/orders/$order->code");
    }

    public function test_cart_and_receipt_keep_the_confirmed_price(): void
    {
        $brush = Product::factory()->create(['name' => 'Bàn chải', 'unit_price' => 20000]);
        $paste = Product::factory()->create(['name' => 'Kem đánh răng', 'unit_price' => 35000]);
        $this->get('/')->assertSee(route('products.show', $brush));
        $this->get("/products/$brush->id")->assertSee('Bàn chải')->assertSee('20.000 VNĐ');
        $this->post("/cart/$brush->id")->assertRedirect('/cart');
        $this->get('/cart')->assertSee('Tổng tiền 20.000 đ');
        $this->patch("/cart/$brush->id", ['action' => 'plus']);
        $this->get('/cart')->assertSee('Tổng tiền 40.000 đ');
        $this->post("/cart/$paste->id");
        $this->get('/cart')->assertSee('Tổng tiền 75.000 đ');
        $this->patch("/cart/$paste->id", ['action' => 'remove']);
        $this->get('/cart')->assertSee('Tổng tiền 40.000 đ')->assertDontSee('Kem đánh răng');

        $response = $this->post('/checkout')->assertSessionMissing('cart');
        $order = DB::table('orders')->sole();
        $response->assertRedirect("/orders/$order->order_code");
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('order_items', ['product_id' => $brush->id, 'quantity' => 2, 'unit_price' => 20000]);
        $brush->update(['unit_price' => 99999, 'is_active' => false]);
        $this->get('/cart')->assertDontSee('Tra cứu đơn hàng');
        $this->get('/admin/orders')->assertRedirect(route('login'));
        $this->get("/orders/$order->order_code")->assertOk()->assertSee($order->order_code)
            ->assertSee('Bàn chải')->assertSeeInOrder(['2 × 20.000 đ', '40.000 đ', 'Tổng tiền', '40.000 đ']);
    }

    public function test_only_owner_can_look_up_other_orders(): void
    {
        $product = Product::factory()->create();
        $this->post("/cart/$product->id");
        $this->post('/checkout');
        $code = DB::table('orders')->value('order_code');
        $this->flushSession();
        $this->get("/orders/$code")->assertNotFound();
        $this->actingAs(\App\Models\User::factory()->create(['is_owner' => false]));
        $this->get("/admin/orders?code=$code")->assertForbidden();
        $this->get("/orders/$code")->assertNotFound();
        $this->actingAs(\App\Models\User::factory()->create(['is_owner' => true]));
        $this->get("/admin/orders?code=$code")->assertRedirect("/orders/$code");
        $this->get("/orders/$code")->assertOk();
        $this->get('/admin/orders?code=invalid')->assertSessionHas('error');
    }

    public function test_price_is_read_again_on_update_and_at_confirmation(): void
    {
        $product = Product::factory()->create(['unit_price' => 20000]);
        $this->post("/cart/$product->id");
        $product->update(['unit_price' => 21500]);
        $this->patch("/cart/$product->id", ['action' => 'plus']);
        $this->get('/cart')->assertSee('Tổng tiền 43.000 đ');
        $product->update(['unit_price' => '21000.50']);
        $this->post('/checkout')->assertRedirect();
        $this->assertDatabaseHas('orders', ['total_amount' => 42001]);
        $this->assertDatabaseHas('order_items', ['quantity' => 2, 'unit_price' => 21000.50]);
    }

    public function test_unavailable_item_blocks_checkout_without_losing_cart(): void
    {
        $this->post('/checkout')->assertSessionHas('error');
        $product = Product::factory()->create();
        $this->post("/cart/$product->id");
        $this->post("/cart/$product->id")->assertSessionHas("cart.$product->id", 2);
        $this->patch("/cart/$product->id", ['action' => 'minus'])->assertSessionHas("cart.$product->id", 1);
        $product->update(['is_active' => false]);
        $this->get("/products/$product->id")->assertNotFound();
        $this->post("/cart/$product->id")->assertNotFound();
        $this->post('/checkout')->assertSessionHas('error')->assertSessionHas("cart.$product->id", 1);
        $this->assertDatabaseCount('orders', 0);
        $this->get('/orders?code=invalid')->assertNotFound();
    }
}
