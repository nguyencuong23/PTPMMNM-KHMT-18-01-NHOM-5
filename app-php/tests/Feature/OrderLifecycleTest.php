<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancellation_review_restores_stock_exactly_once(): void
    {
        [$buyer, $owner, $order, $sku] = $this->makeOrder();

        $this->actingAs($buyer)->post(route('orders.cancel', $order), ['reason' => 'Đặt nhầm'])
            ->assertRedirect(route('orders.show', $order));
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
        $this->assertDatabaseHas('skus', ['id' => $sku, 'stock' => 3]);

        $this->actingAs($owner)->patch(route('admin.sales.update', $order), ['action' => 'confirm'])
            ->assertSessionHasErrors('action');
        $this->patch(route('admin.cancellations.review', $order->id), ['decision' => 'approved'])
            ->assertSessionHas('status');
        $this->patch(route('admin.cancellations.review', $order->id), ['decision' => 'approved'])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'cancelled', 'payment_status' => 'unpaid']);
        $this->assertDatabaseHas('skus', ['id' => $sku, 'stock' => 5]);
        $this->assertDatabaseHas('stock_movements', [
            'sku_id' => $sku, 'order_id' => $order->id, 'delta' => 2, 'stock_before' => 3, 'stock_after' => 5,
        ]);
        $this->assertSame(1, DB::table('stock_movements')->where('order_id', $order->id)->where('delta', '>', 0)->count());
    }

    public function test_rejecting_cancellation_keeps_the_order_and_stock_unchanged(): void
    {
        [$buyer, $owner, $order, $sku] = $this->makeOrder();

        $this->actingAs($buyer)->post(route('orders.cancel', $order), ['reason' => 'Đặt nhầm']);
        $this->actingAs($owner)->patch(route('admin.cancellations.review', $order->id), ['decision' => 'rejected'])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
        $this->assertDatabaseHas('skus', ['id' => $sku, 'stock' => 3]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cancellation_does_not_partially_restore_stock_when_one_sku_has_unknown_stock(): void
    {
        [$buyer, $owner, $order, $sku] = $this->makeOrder();
        $product = $order->items()->firstOrFail()->product_id;
        $unknown = DB::table('skus')->insertGetId([
            'product_id' => $product, 'code' => 'BANH-TEST-CHUA-KIEM', 'unit_price' => 12000,
        ]);
        $order->items()->create([
            'product_id' => $product, 'sku_id' => $unknown, 'stock_code' => 'BANH-TEST-CHUA-KIEM',
            'product_name' => 'Tên khi đặt', 'quantity' => 1, 'unit_price' => 12000,
        ]);

        $this->actingAs($buyer)->post(route('orders.cancel', $order), ['reason' => 'Đặt nhầm']);
        $this->actingAs($owner)->patch(route('admin.cancellations.review', $order->id), ['decision' => 'approved'])
            ->assertSessionHasErrors('action');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
        $this->assertDatabaseHas('order_cancellations', ['order_id' => $order->id, 'status' => 'pending']);
        $this->assertDatabaseHas('skus', ['id' => $sku, 'stock' => 3]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cod_fulfillment_validates_order_and_payment_transitions(): void
    {
        [$buyer, $owner, $order] = $this->makeOrder();

        $this->actingAs($owner);
        $url = route('admin.sales.update', $order);
        $this->patch($url, ['action' => 'dispatch'])->assertSessionHasErrors('action');
        $this->patch($url, ['action' => 'payment_paid'])->assertSessionHasErrors('action');
        foreach (['confirm', 'prepare', 'dispatch', 'deliver'] as $action) {
            $this->patch($url, ['action' => $action])->assertSessionHasNoErrors()
                ->assertRedirect(route('admin.sales.show', $order));
        }
        $this->patch($url, ['action' => 'complete'])->assertSessionHasErrors('action');
        $this->patch($url, ['action' => 'payment_paid'])->assertSessionHasNoErrors();
        $this->patch($url, ['action' => 'complete'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id, 'status' => 'completed', 'shipping_status' => 'delivered', 'payment_status' => 'paid',
        ]);
        $this->assertSame(6, DB::table('order_events')->where('order_id', $order->id)->count());
        $this->get(route('admin.sales.show', $order))->assertOk()->assertSee('Lịch sử xử lý');
        $this->actingAs($buyer)->get(route('orders.show', $order))->assertOk()->assertSee('Đã thanh toán');
    }

    public function test_order_snapshot_and_ownership_for_legacy_data(): void
    {
        [$buyer, $owner, $order] = $this->makeOrder();
        $order->update(['checkout_key' => null, 'status' => null, 'shipping_status' => null, 'payment_status' => null]);
        DB::table('products')->update(['name' => 'Tên sản phẩm mới', 'unit_price' => 99999]);

        $this->actingAs(User::factory()->create())->get(route('orders.show', $order))->assertNotFound();
        $this->get(route('admin.sales.show', $order))->assertForbidden();
        $this->patch(route('admin.sales.update', $order), ['action' => 'confirm'])->assertForbidden();

        $this->actingAs($buyer)->get(route('orders.show', $order))->assertOk()
            ->assertSee('Tên khi đặt')->assertDontSee('Tên sản phẩm mới');

        $this->post(route('orders.cancel', $order), ['reason' => 'Đặt nhầm']);
        $this->actingAs($owner)->patch(route('admin.cancellations.review', $order->id), ['decision' => 'approved'])
            ->assertSessionHas('status');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'cancelled', 'payment_status' => null]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_dashboard_revenue_only_counts_completed_orders_with_payment(): void
    {
        [$buyer, $owner, $order] = $this->makeOrder();
        $order->update(['status' => 'completed', 'shipping_status' => 'delivered', 'payment_status' => 'paid']);

        foreach ([['pending', 'unpaid'], ['shipping', 'paid'], ['completed', 'refunded'], ['completed', 'unpaid']] as [$status, $payment]) {
            Order::create([
                'order_code' => 'DH-'.Str::upper(Str::random(16)),
                'user_id' => $buyer->id,
                'ordered_at' => now(),
                'status' => $status,
                'payment_status' => $payment,
                'total_amount' => 98765,
            ]);
        }

        $this->actingAs($owner)->get(route('admin'))->assertOk()
            ->assertViewHas('totalRevenueFormatted', '29.000 VNĐ')
            ->assertViewHas('chartData.orderSeries', [5])
            ->assertViewHas('chartData.revenueSeries', [29000.0]);
        $this->get(route('admin.sales.index', ['status' => 'completed', 'code' => $order->order_code]))
            ->assertOk()->assertViewHas('orders', fn ($orders) => $orders->total() === 1);
    }

    private function makeOrder(): array
    {
        $buyer = User::factory()->create();
        $owner = User::factory()->create(['is_owner' => true]);
        $product = DB::table('products')->insertGetId(['stock_code' => 'BANH-TEST', 'name' => 'Bánh', 'unit_price' => 12000]);
        $sku = DB::table('skus')->insertGetId([
            'product_id' => $product, 'code' => 'BANH-TEST-2', 'stock' => 3, 'unit_price' => 12000,
        ]);
        $order = Order::create([
            'order_code' => 'DH-'.Str::upper(Str::random(16)),
            'user_id' => $buyer->id,
            'ordered_at' => now(),
            'checkout_key' => (string) Str::uuid(),
            'total_amount' => 29000,
            'shipping_fee' => 5000,
            'status' => 'pending',
            'shipping_status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
            'recipient_name' => 'Người nhận thử',
            'province' => 'Hà Nội',
            'ward' => 'Phường Tây Hồ',
            'address' => 'Địa chỉ thử',
            'phone' => '0900000000',
            'shipping_method' => 'Cửa hàng tự giao',
        ]);
        $order->items()->create([
            'product_id' => $product, 'sku_id' => $sku, 'stock_code' => 'BANH-TEST-2',
            'product_name' => 'Tên khi đặt', 'variant_label' => 'Hộp 2 cái', 'quantity' => 2, 'unit_price' => 12000,
        ]);

        return [$buyer, $owner, $order, $sku];
    }
}
