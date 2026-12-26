<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderReorderTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    private function createOrderWithItems(User $user, string $code, array $items): Order
    {
        $total = 0;
        foreach ($items as $entry) {
            $total += (float) $entry['unit_price'] * (int) $entry['quantity'];
        }

        $order = Order::create([
            'order_code' => $code,
            'user_id' => $user->id,
            'total_amount' => $total,
            'ordered_at' => now()->subDay(),
            'status' => 'completed',
            'shipping_status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
        ]);

        foreach ($items as $entry) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $entry['product_id'],
                'sku_id' => $entry['sku_id'] ?? null,
                'stock_code' => $entry['stock_code'],
                'product_name' => $entry['product_name'],
                'unit_price' => $entry['unit_price'],
                'quantity' => $entry['quantity'],
                'line_total' => (float) $entry['unit_price'] * (int) $entry['quantity'],
            ]);
        }

        return $order;
    }

    public function test_guests_and_other_users_cannot_reorder_an_order(): void
    {
        $alice = User::factory()->create(['is_owner' => false]);
        $bob = User::factory()->create(['is_owner' => false]);
        $owner = User::factory()->create(['is_owner' => true]);

        $product = Product::create(['stock_code' => 'RO-01', 'name' => 'Bàn chải', 'unit_price' => 25000, 'is_active' => true]);
        $sku = $product->skus()->where('is_primary', true)->first();
        $sku->update(['stock' => 10, 'is_active' => true]);

        $order = $this->createOrderWithItems($alice, 'DH-RO-001', [[
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'stock_code' => $sku->code,
            'product_name' => $product->name,
            'unit_price' => 25000,
            'quantity' => 2,
        ]]);

        $this->post(route('orders.reorder', $order->order_code))->assertRedirect(route('login'));
        $this->actingAs($bob)->post(route('orders.reorder', $order->order_code))->assertNotFound();
        $this->actingAs($owner)->post(route('orders.reorder', $order->order_code))->assertNotFound();

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_buyer_can_reorder_using_live_current_price_and_merges_with_existing_cart(): void
    {
        $buyer = User::factory()->create(['is_owner' => false]);
        $product = Product::create(['stock_code' => 'RO-02', 'name' => 'Kem đánh răng', 'unit_price' => 30000, 'is_active' => true]);
        $sku = $product->skus()->where('is_primary', true)->first();
        $sku->update(['stock' => 10, 'is_active' => true]);

        $order = $this->createOrderWithItems($buyer, 'DH-RO-002', [[
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'stock_code' => $sku->code,
            'product_name' => $product->name,
            'unit_price' => 30000,
            'quantity' => 2,
        ]]);

        // Price changed after original order, and buyer already has 1 in cart
        $sku->update(['unit_price' => 38000]);
        CartItem::create([
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'quantity' => 1,
            'quoted_price' => 30000,
        ]);

        $this->actingAs($buyer)
            ->post(route('orders.reorder', $order->order_code))
            ->assertRedirect(route('cart'))
            ->assertSessionHas('status', 'Đã thêm 1 sản phẩm từ đơn DH-RO-002 vào giỏ hàng.');

        $line = CartItem::where('user_id', $buyer->id)->where('sku_id', $sku->id)->firstOrFail();
        $this->assertSame(3, $line->quantity);
        $this->assertSame('38000.00', $line->quoted_price);
    }

    public function test_reorder_skips_hidden_or_out_of_stock_items_and_caps_at_live_stock(): void
    {
        $buyer = User::factory()->create(['is_owner' => false]);

        $available = Product::create(['stock_code' => 'RO-OK', 'name' => 'Cốc sứ', 'unit_price' => 50000, 'is_active' => true]);
        $availableSku = $available->skus()->where('is_primary', true)->first();
        $availableSku->update(['stock' => 2, 'is_active' => true]);

        $hidden = Product::create(['stock_code' => 'RO-HID', 'name' => 'Món đã ẩn', 'unit_price' => 40000, 'is_active' => false]);
        $hiddenSku = $hidden->skus()->where('is_primary', true)->first();
        $hiddenSku->update(['stock' => 10, 'is_active' => true]);

        $outOfStock = Product::create(['stock_code' => 'RO-OOS', 'name' => 'Món hết hàng', 'unit_price' => 60000, 'is_active' => true]);
        $oosSku = $outOfStock->skus()->where('is_primary', true)->first();
        $oosSku->update(['stock' => 0, 'is_active' => true]);

        $order = $this->createOrderWithItems($buyer, 'DH-RO-003', [
            [
                'product_id' => $available->id,
                'sku_id' => $availableSku->id,
                'stock_code' => $availableSku->code,
                'product_name' => $available->name,
                'unit_price' => 50000,
                'quantity' => 5,
            ],
            [
                'product_id' => $hidden->id,
                'sku_id' => $hiddenSku->id,
                'stock_code' => $hiddenSku->code,
                'product_name' => $hidden->name,
                'unit_price' => 40000,
                'quantity' => 1,
            ],
            [
                'product_id' => $outOfStock->id,
                'sku_id' => $oosSku->id,
                'stock_code' => $oosSku->code,
                'product_name' => $outOfStock->name,
                'unit_price' => 60000,
                'quantity' => 1,
            ],
        ]);

        $this->actingAs($buyer)
            ->post(route('orders.reorder', $order->order_code))
            ->assertRedirect(route('cart'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $buyer->id,
            'sku_id' => $availableSku->id,
            'quantity' => 2,
        ]);
    }

    public function test_reorder_returns_error_when_no_items_are_available(): void
    {
        $buyer = User::factory()->create(['is_owner' => false]);
        $out = Product::create(['stock_code' => 'RO-NONE', 'name' => 'Hết sạch', 'unit_price' => 20000, 'is_active' => true]);
        $sku = $out->skus()->where('is_primary', true)->first();
        $sku->update(['stock' => 0, 'is_active' => true]);

        $order = $this->createOrderWithItems($buyer, 'DH-RO-004', [[
            'product_id' => $out->id,
            'sku_id' => $sku->id,
            'stock_code' => $sku->code,
            'product_name' => $out->name,
            'unit_price' => 20000,
            'quantity' => 1,
        ]]);

        $this->actingAs($buyer)
            ->from(route('orders.index'))
            ->post(route('orders.reorder', $order->order_code))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_order_history_and_detail_show_reorder_button_for_buyer(): void
    {
        $buyer = User::factory()->create(['is_owner' => false]);
        $product = Product::create(['stock_code' => 'RO-UI', 'name' => 'Khăn mặt', 'unit_price' => 42000, 'is_active' => true]);
        $sku = $product->skus()->where('is_primary', true)->first();
        $sku->update(['stock' => 5, 'is_active' => true]);

        $order = $this->createOrderWithItems($buyer, 'DH-RO-005', [[
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'stock_code' => $sku->code,
            'product_name' => $product->name,
            'unit_price' => 42000,
            'quantity' => 1,
        ]]);

        $this->actingAs($buyer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee(route('orders.reorder', $order->order_code))
            ->assertSee('Mua lại');

        $this->actingAs($buyer)
            ->get(route('orders.show', $order->order_code))
            ->assertOk()
            ->assertSee(route('orders.reorder', $order->order_code))
            ->assertSee('Mua lại đơn này');
    }
}
