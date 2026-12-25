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

    public function test_admin_sales_filters_by_payment_status_and_total_amount(): void
    {
        [$buyer, $owner, $order] = $this->makeOrder();
        $order->update([
            'payment_status' => 'paid',
            'total_amount' => 50000,
            'recipient_name' => 'Nguyễn Văn An',
            'ordered_at' => '2026-12-19 18:00:00', // 2026-12-20 01:00 Asia/Ho_Chi_Minh
        ]);

        $unpaidLow = Order::create([
            'order_code' => 'DH-'.Str::upper(Str::random(16)),
            'user_id' => $buyer->id,
            'ordered_at' => '2026-12-18 10:00:00',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'total_amount' => 20000,
            'recipient_name' => 'Trần Thị Bình',
        ]);
        $unpaidMid = Order::create([
            'order_code' => 'DH-'.Str::upper(Str::random(16)),
            'user_id' => $buyer->id,
            'ordered_at' => '2026-12-21 05:00:00',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'total_amount' => 100000,
            'recipient_name' => 'Lê Minh Cường',
        ]);
        $paidHigh = Order::create([
            'order_code' => 'DH-'.Str::upper(Str::random(16)),
            'user_id' => $buyer->id,
            'ordered_at' => '2026-12-25 02:00:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 250000,
            'recipient_name' => 'Phạm Thu Dung',
        ]);

        $this->actingAs($owner);

        $this->get(route('admin.sales.index'))
            ->assertOk()
            ->assertSee('<h1>Đơn hàng</h1>', false)
            ->assertDontSee('class="button button-outline" href="'.route('admin.cancellations').'"', false)
            ->assertSee('data-standalone-range', false)
            ->assertSee('data-range-max="250000"', false);

        $this->get(route('admin.sales.index', ['date_from' => '2026-12-20', 'date_to' => '2026-12-20']))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertDontSee($unpaidLow->order_code)
            ->assertDontSee($unpaidMid->order_code)
            ->assertDontSee($paidHigh->order_code);

        $this->get(route('admin.sales.index', ['date_from' => '2026-12-22', 'date_to' => '2026-12-20']))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee($unpaidMid->order_code)
            ->assertDontSee($unpaidLow->order_code)
            ->assertDontSee($paidHigh->order_code);

        $this->get(route('admin.sales.index', ['recipient' => 'Bình']))
            ->assertOk()
            ->assertSee($unpaidLow->order_code)
            ->assertDontSee($order->order_code)
            ->assertDontSee($unpaidMid->order_code)
            ->assertDontSee($paidHigh->order_code);

        $this->get(route('admin.sales.index', ['payment_status' => 'paid']))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee($paidHigh->order_code)
            ->assertDontSee($unpaidLow->order_code)
            ->assertDontSee($unpaidMid->order_code);

        $this->get(route('admin.sales.index', ['payment_status' => 'unpaid']))
            ->assertOk()
            ->assertSee($unpaidLow->order_code)
            ->assertSee($unpaidMid->order_code)
            ->assertDontSee($order->order_code)
            ->assertDontSee($paidHigh->order_code);

        $this->get(route('admin.sales.index', ['total_min' => 50000]))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee($unpaidMid->order_code)
            ->assertSee($paidHigh->order_code)
            ->assertDontSee($unpaidLow->order_code);

        $this->get(route('admin.sales.index', ['total_max' => 100000]))
            ->assertOk()
            ->assertSee($unpaidLow->order_code)
            ->assertSee($order->order_code)
            ->assertSee($unpaidMid->order_code)
            ->assertDontSee($paidHigh->order_code);

        $this->get(route('admin.sales.index', ['total_min' => 50000, 'total_max' => 100000]))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee($unpaidMid->order_code)
            ->assertDontSee($unpaidLow->order_code)
            ->assertDontSee($paidHigh->order_code);

        $this->get(route('admin.sales.index', ['payment_status' => 'paid', 'total_min' => 50000, 'total_max' => 100000]))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertDontSee($unpaidMid->order_code)
            ->assertDontSee($paidHigh->order_code);

        $this->get(route('admin.sales.index', ['total_min' => 100000, 'total_max' => 50000]))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee($unpaidMid->order_code)
            ->assertDontSee($unpaidLow->order_code)
            ->assertDontSee($paidHigh->order_code);
    }

    public function test_admin_cancellations_filters_by_code_recipient_status_date_and_total(): void
    {
        [$buyer, $owner, $orderPending] = $this->makeOrder();
        $orderPending->update([
            'status' => 'pending',
            'total_amount' => 50000,
            'recipient_name' => 'Nguyễn Văn An',
        ]);
        DB::table('order_cancellations')->insert([
            'order_id' => $orderPending->id,
            'reason' => 'Đặt nhầm',
            'status' => 'pending',
            'requested_at' => '2026-12-19 18:00:00', // 2026-12-20 01:00 Asia/Ho_Chi_Minh
        ]);

        $orderApproved = Order::create([
            'order_code' => 'DH-'.Str::upper(Str::random(16)),
            'user_id' => $buyer->id,
            'ordered_at' => '2026-12-18 10:00:00',
            'status' => 'cancelled',
            'payment_status' => 'unpaid',
            'total_amount' => 150000,
            'recipient_name' => 'Trần Thị Bình',
        ]);
        DB::table('order_cancellations')->insert([
            'order_id' => $orderApproved->id,
            'reason' => 'Đổi ý',
            'status' => 'approved',
            'requested_at' => '2026-12-18 10:00:00',
            'reviewed_at' => '2026-12-18 11:00:00',
        ]);

        $orderRejected = Order::create([
            'order_code' => 'DH-'.Str::upper(Str::random(16)),
            'user_id' => $buyer->id,
            'ordered_at' => '2026-12-21 05:00:00',
            'status' => 'shipping',
            'payment_status' => 'unpaid',
            'total_amount' => 250000,
            'recipient_name' => 'Lê Minh Cường',
        ]);
        DB::table('order_cancellations')->insert([
            'order_id' => $orderRejected->id,
            'reason' => 'Giao chậm',
            'status' => 'rejected',
            'requested_at' => '2026-12-21 05:00:00',
            'reviewed_at' => '2026-12-21 06:00:00',
        ]);

        $this->actingAs($owner);

        $this->get(route('admin.cancellations'))
            ->assertOk()
            ->assertSee('data-standalone-range', false)
            ->assertSee('data-range-max="250000"', false)
            ->assertSee($orderPending->order_code)
            ->assertSee($orderApproved->order_code)
            ->assertSee($orderRejected->order_code);

        $this->get(route('admin.cancellations', ['code' => $orderApproved->order_code]))
            ->assertOk()
            ->assertSee($orderApproved->order_code)
            ->assertDontSee($orderPending->order_code)
            ->assertDontSee($orderRejected->order_code);

        $this->get(route('admin.cancellations', ['recipient' => 'Bình']))
            ->assertOk()
            ->assertSee($orderApproved->order_code)
            ->assertDontSee($orderPending->order_code)
            ->assertDontSee($orderRejected->order_code);

        $this->get(route('admin.cancellations', ['status' => 'pending']))
            ->assertOk()
            ->assertSee($orderPending->order_code)
            ->assertDontSee($orderApproved->order_code)
            ->assertDontSee($orderRejected->order_code);

        $this->get(route('admin.cancellations', ['order_status' => 'shipping']))
            ->assertOk()
            ->assertSee($orderRejected->order_code)
            ->assertDontSee($orderPending->order_code)
            ->assertDontSee($orderApproved->order_code);

        $this->get(route('admin.cancellations', ['date_from' => '2026-12-20', 'date_to' => '2026-12-20']))
            ->assertOk()
            ->assertSee($orderPending->order_code)
            ->assertDontSee($orderApproved->order_code)
            ->assertDontSee($orderRejected->order_code);

        $this->get(route('admin.cancellations', ['total_min' => 100000, 'total_max' => 200000]))
            ->assertOk()
            ->assertSee($orderApproved->order_code)
            ->assertDontSee($orderPending->order_code)
            ->assertDontSee($orderRejected->order_code);

        $this->get(route('admin.cancellations', ['date_from' => '2026-12-22', 'date_to' => '2026-12-20']))
            ->assertOk()
            ->assertSee($orderPending->order_code)
            ->assertSee($orderRejected->order_code)
            ->assertDontSee($orderApproved->order_code);

        $this->get(route('admin.cancellations', ['total_min' => 200000, 'total_max' => 100000]))
            ->assertOk()
            ->assertSee($orderApproved->order_code)
            ->assertDontSee($orderPending->order_code)
            ->assertDontSee($orderRejected->order_code);
    }

    public function test_owner_can_directly_change_order_status_with_shipping_sync_and_stock_restore(): void
    {
        [$buyer, $owner, $order, $sku] = $this->makeOrder();
        $url = route('admin.sales.update', $order);

        $this->actingAs($owner)
            ->get(route('admin.sales.show', $order))
            ->assertOk()
            ->assertSee('Trạng thái đơn hàng')
            ->assertSee('name="status"', false);

        $this->patch($url, ['status' => 'shipping', 'tracking_code' => 'VD-123'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.sales.show', $order));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'shipping',
            'shipping_status' => 'shipping',
            'tracking_code' => 'VD-123',
        ]);
        $this->assertSame(1, DB::table('order_events')->where('order_id', $order->id)->count());

        $this->patch($url, ['status' => 'delivered'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.sales.show', $order));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'delivered',
            'shipping_status' => 'delivered',
        ]);

        $this->patch($url, ['status' => 'cancelled'])
            ->assertSessionHasErrors('event_note');

        $this->patch($url, ['status' => 'cancelled', 'event_note' => 'Khách báo hủy'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.sales.show', $order));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'shipping_status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('skus', ['id' => $sku, 'stock' => 5]);

        $this->patch($url, ['status' => 'cancelled', 'event_note' => 'Thử hủy lại'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('skus', ['id' => $sku, 'stock' => 5]);
        $this->assertSame(1, DB::table('stock_movements')->where('order_id', $order->id)->where('delta', '>', 0)->count());

        $this->patch($url, ['status' => 'pending'])
            ->assertSessionHasErrors('status');
        $this->patch($url, ['status' => 'shipping'])
            ->assertSessionHasErrors('status');

        $completedOrder = Order::create([
            'order_code' => 'DH-'.Str::upper(Str::random(16)),
            'user_id' => $buyer->id,
            'ordered_at' => now(),
            'checkout_key' => (string) Str::uuid(),
            'total_amount' => 29000,
            'shipping_fee' => 5000,
            'status' => 'completed',
            'shipping_status' => 'delivered',
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
        ]);
        $this->patch(route('admin.sales.update', $completedOrder), ['status' => 'cancelled', 'event_note' => 'Thử hủy đơn hoàn tất'])
            ->assertSessionHasErrors('status');

        $paidOrder = Order::create([
            'order_code' => 'DH-'.Str::upper(Str::random(16)),
            'user_id' => $buyer->id,
            'ordered_at' => now(),
            'checkout_key' => (string) Str::uuid(),
            'total_amount' => 29000,
            'shipping_fee' => 5000,
            'status' => 'pending',
            'shipping_status' => 'pending',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
        ]);
        $this->patch(route('admin.sales.update', $paidOrder), ['status' => 'cancelled', 'event_note' => 'Thử hủy đơn đã thanh toán'])
            ->assertSessionHasErrors('status');

        $pendingOrder = Order::create([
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
        ]);
        $this->actingAs($buyer)->post(route('orders.cancel', $pendingOrder), ['reason' => 'Đặt nhầm']);
        $this->actingAs($owner)->patch(route('admin.sales.update', $pendingOrder), ['status' => 'shipping'])
            ->assertSessionHasErrors('status');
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
