<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShoppingTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_and_receipt_keep_the_confirmed_price(): void
    {
        $brush = Product::factory()->create(['name' => 'Bàn chải', 'unit_price' => 20000]);
        $paste = Product::factory()->create(['name' => 'Kem đánh răng', 'unit_price' => 35000]);
        $this->get('/')->assertSee(route('products.show', $brush));
        $this->get("/products/$brush->id")->assertSee('Bàn chải')->assertSee('20.000 đ');
        $this->post("/cart/$brush->id")->assertRedirect('/cart');
        $this->get('/cart')->assertSee('Tổng tiền 20.000 đ');
        $this->patch("/cart/$brush->id", ['action' => 'plus']);
        $this->get('/cart')->assertSee('Tổng tiền 40.000 đ');
        $this->post("/cart/$paste->id");
        $this->get('/cart')->assertSee('Tổng tiền 75.000 đ');
        $this->patch("/cart/$paste->id", ['action' => 'remove']);
        $this->get('/cart')->assertSee('Tổng tiền 40.000 đ')->assertDontSee('Kem đánh răng');
        $brush->update(['unit_price' => '21000.50']);
        $response = $this->post('/checkout')->assertSessionMissing('cart');
        $order = DB::table('orders')->sole();
        $response->assertRedirect("/orders/$order->code");
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('order_items', ['product_id' => $brush->id, 'quantity' => 2, 'unit_price' => 21000.50]);
        $brush->update(['unit_price' => 99999, 'is_active' => false]);
        $this->get("/orders?code=$order->code")->assertRedirect("/orders/$order->code");
        $this->get("/orders/$order->code")->assertOk()->assertSee($order->code)
            ->assertSee('Bàn chải')->assertSee('2 × 21.000,50 đ')->assertSee('Tổng tiền 42.001 đ');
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
        $this->get('/orders?code=invalid')->assertSessionHas('error');
    }
}
