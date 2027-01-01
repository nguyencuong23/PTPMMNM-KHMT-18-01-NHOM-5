<?php

namespace Tests\Feature;

use App\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\CheckoutService;
use App\Services\OrderLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createOrder(User $user, array $overrides = []): Order
    {
        return Order::query()->create(array_merge([
            'order_code' => 'DH-NOTIFY-'.strtoupper(substr(uniqid(), -6)),
            'user_id' => $user->id,
            'total_amount' => 150000,
            'ordered_at' => now(),
            'status' => 'pending',
            'shipping_status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
            'recipient_name' => $user->name,
            'phone' => '0901234567',
            'province' => 'Đà Nẵng',
            'ward' => 'Phường Hải Châu',
            'address' => '123 Nguyễn Văn Linh',
            'shipping_method' => 'Giao tiêu chuẩn',
            'shipping_fee' => 20000,
        ], $overrides));
    }

    public function test_guest_is_redirected_from_notification_routes(): void
    {
        $user = User::factory()->create();
        $notification = UserNotification::query()->create([
            'user_id' => $user->id,
            'type' => 'order_placed',
            'title' => 'Đơn mới',
            'body' => 'Nội dung thông báo',
            'action_url' => '/my-orders',
        ]);

        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->post(route('notifications.read', $notification->id))->assertRedirect(route('login'));
        $this->post(route('notifications.read_all'))->assertRedirect(route('login'));
    }

    public function test_placing_order_creates_unread_notification_and_header_badge(): void
    {
        $buyer = User::factory()->create();
        $product = Product::factory()->create(['unit_price' => 50000]);
        $sku = $product->skus()->firstOrFail();
        $sku->update(['stock' => 10, 'unit_price' => 50000, 'is_active' => true]);

        $methodId = DB::table('shipping_methods')->insertGetId([
            'name' => 'Giao tiêu chuẩn',
            'province' => 'Đà Nẵng',
            'ward' => null,
            'fee' => 20000,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $priced = Cart::priceSingle($product->id, $sku->id, 2, (string) $sku->unit_price, true);
        $code = app(CheckoutService::class)->place($buyer, [
            'checkout_key' => 'key-notify-place',
            'version' => $priced['version'],
            'shipping_method_id' => $methodId,
            'quoted_fee' => '20000.00',
            'recipient_name' => 'Khách Thử',
            'phone' => '0901234567',
            'province' => 'Đà Nẵng',
            'ward' => 'Phường Hải Châu',
            'address' => '12 Lê Duẩn',
            'note' => null,
            'payment_method' => 'cod',
        ], [
            'product_id' => $product->id,
            'sku_id' => $sku->id,
            'quantity' => 2,
            'quoted_price' => (string) $sku->unit_price,
        ]);

        $notification = UserNotification::query()->where('user_id', $buyer->id)->first();
        $this->assertNotNull($notification);
        $this->assertSame('order_placed', $notification->type);
        $this->assertNull($notification->read_at);
        $this->assertStringContainsString($code, $notification->title);
        $this->assertSame('/orders/'.$code, $notification->safeActionUrl());

        $this->actingAs($buyer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-notify-badge', false)
            ->assertSee($notification->title);
    }

    public function test_order_lifecycle_updates_generate_notifications_including_points_earned(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $buyer = User::factory()->create();
        $order = $this->createOrder($buyer, ['total_amount' => 150000]);
        $lifecycle = app(OrderLifecycle::class);

        $lifecycle->apply($order, ['action' => 'confirm'], $owner->id, null);
        $lifecycle->apply($order, ['action' => 'prepare'], $owner->id, null);
        $lifecycle->apply($order, ['action' => 'dispatch', 'tracking_code' => 'GHTK-999'], $owner->id, null);
        $lifecycle->apply($order, ['action' => 'deliver'], $owner->id, null);
        $lifecycle->apply($order, ['action' => 'payment_paid'], $owner->id, null);
        $lifecycle->apply($order, ['action' => 'complete'], $owner->id, null);

        $types = UserNotification::query()
            ->where('user_id', $buyer->id)
            ->orderBy('id')
            ->pluck('type')
            ->all();

        $this->assertSame([
            'order_confirmed',
            'order_preparing',
            'order_shipping',
            'order_delivered',
            'payment_paid',
            'order_completed',
        ], $types);

        $shipping = UserNotification::query()->where('user_id', $buyer->id)->where('type', 'order_shipping')->firstOrFail();
        $this->assertStringContainsString('GHTK-999', $shipping->body);

        $completed = UserNotification::query()->where('user_id', $buyer->id)->where('type', 'order_completed')->firstOrFail();
        $this->assertStringContainsString('+15 điểm thưởng', $completed->body);
    }

    public function test_cancellation_review_notifies_buyer(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $buyer = User::factory()->create();

        $orderApproved = $this->createOrder($buyer, ['order_code' => 'DH-CAN-APP']);
        DB::table('order_cancellations')->insert([
            'order_id' => $orderApproved->id,
            'reason' => 'Đổi ý mua hàng',
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        $orderRejected = $this->createOrder($buyer, ['order_code' => 'DH-CAN-REJ']);
        DB::table('order_cancellations')->insert([
            'order_id' => $orderRejected->id,
            'reason' => 'Nhầm địa chỉ',
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        $this->actingAs($owner)
            ->patch(route('admin.cancellations.review', $orderApproved->id), ['decision' => 'approved'])
            ->assertRedirect();

        $this->actingAs($owner)
            ->patch(route('admin.cancellations.review', $orderRejected->id), ['decision' => 'rejected'])
            ->assertRedirect();

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $buyer->id,
            'order_id' => $orderApproved->id,
            'type' => 'cancel_approved',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $buyer->id,
            'order_id' => $orderRejected->id,
            'type' => 'cancel_rejected',
        ]);
    }

    public function test_mark_read_open_redirect_protection_and_idor_isolation(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $valid = UserNotification::query()->create([
            'user_id' => $userA->id,
            'type' => 'order_confirmed',
            'title' => 'Đơn đã xác nhận',
            'body' => 'Chi tiết đơn hợp lệ',
            'action_url' => '/orders/DH-SAFE-1',
        ]);

        $unsafe = UserNotification::query()->create([
            'user_id' => $userA->id,
            'type' => 'order_updated',
            'title' => 'Liên kết ngoài',
            'body' => 'Kiểm tra open redirect',
            'action_url' => '//evil.example/phish',
        ]);

        // IDOR: User B cannot mark User A's notification as read
        $this->actingAs($userB)
            ->post(route('notifications.read', $valid->id))
            ->assertNotFound();
        $this->assertNull($valid->fresh()->read_at);

        // User A opens valid internal URL -> marks read and redirects safely
        $this->actingAs($userA)
            ->post(route('notifications.read', $valid->id), ['open' => '1'])
            ->assertRedirect('/orders/DH-SAFE-1');
        $this->assertNotNull($valid->fresh()->read_at);

        // User A opens unsafe protocol-relative URL -> marks read, refuses external redirect
        $this->actingAs($userA)
            ->from(route('notifications.index'))
            ->post(route('notifications.read', $unsafe->id), ['open' => '1'])
            ->assertRedirect(route('notifications.index'));
        $this->assertNotNull($unsafe->fresh()->read_at);
    }

    public function test_mark_all_read_and_unread_filter_are_scoped_to_current_user(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $a1 = UserNotification::query()->create([
            'user_id' => $userA->id,
            'type' => 'order_placed',
            'title' => 'Thông báo A chưa đọc',
            'body' => 'Nội dung A1',
        ]);
        $a2 = UserNotification::query()->create([
            'user_id' => $userA->id,
            'type' => 'order_confirmed',
            'title' => 'Thông báo A đã đọc',
            'body' => 'Nội dung A2',
            'read_at' => now(),
        ]);
        $b1 = UserNotification::query()->create([
            'user_id' => $userB->id,
            'type' => 'order_placed',
            'title' => 'Thông báo B chưa đọc',
            'body' => 'Nội dung B1',
        ]);

        $response = $this->actingAs($userA)
            ->get(route('notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertSee('Thông báo A chưa đọc')
            ->assertDontSee('Thông báo B chưa đọc');

        $filteredIds = collect($response->viewData('notifications')->items())->pluck('id')->all();
        $this->assertSame([$a1->id], $filteredIds);

        $this->actingAs($userA)
            ->post(route('notifications.read_all'))
            ->assertRedirect();

        $this->assertNotNull($a1->fresh()->read_at);
        $this->assertNotNull($a2->fresh()->read_at);
        $this->assertNull($b1->fresh()->read_at);
    }
}
