<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\User;
use App\Services\LoyaltyService;
use App\Services\OrderLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoyaltyPointTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    private function createOrder(User $user, string $code, float $total, string $status, string $paymentStatus): Order
    {
        return Order::create([
            'order_code' => $code,
            'user_id' => $user->id,
            'total_amount' => $total,
            'ordered_at' => now(),
            'status' => $status,
            'shipping_status' => $status === 'cancelled' ? 'cancelled' : ($status === 'completed' || $status === 'delivered' ? 'delivered' : 'pending'),
            'payment_status' => $paymentStatus,
            'payment_method' => 'cod',
        ]);
    }

    public function test_completed_paid_order_awards_points_once_and_non_eligible_orders_award_zero(): void
    {
        $user = User::factory()->create();
        $loyalty = app(LoyaltyService::class);

        $pending = $this->createOrder($user, 'DH-PT-PEND', 250000, 'pending', 'unpaid');
        $unpaidCompleted = $this->createOrder($user, 'DH-PT-UNPAID', 300000, 'completed', 'unpaid');
        $cancelled = $this->createOrder($user, 'DH-PT-CANCEL', 500000, 'cancelled', 'unpaid');
        $eligible = $this->createOrder($user, 'DH-PT-OK', 189900, 'completed', 'paid');

        foreach ([$pending, $unpaidCompleted, $cancelled, $eligible, $eligible] as $order) {
            $loyalty->syncForOrder($order);
        }

        $this->assertDatabaseCount('point_transactions', 1);
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $user->id,
            'order_id' => $eligible->id,
            'type' => 'earn',
            'points' => 18,
        ]);
    }

    public function test_refunding_completed_paid_order_creates_single_reversal_transaction(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $buyer = User::factory()->create();
        $lifecycle = app(OrderLifecycle::class);
        $loyalty = app(LoyaltyService::class);

        $order = $this->createOrder($buyer, 'DH-PT-REF', 350000, 'delivered', 'paid');
        $lifecycle->apply($order, ['action' => 'complete'], $owner->id, null);

        $this->assertSame(35, (int) $buyer->pointTransactions()->sum('points'));

        $lifecycle->apply($order->fresh(), [
            'action' => 'payment_refunded',
            'event_note' => 'Hoàn tiền cho khách hàng',
        ], $owner->id, null);

        // Repeat sync must remain idempotent
        $loyalty->syncForOrder($order->fresh());

        $this->assertSame(2, PointTransaction::where('order_id', $order->id)->count());
        $this->assertDatabaseHas('point_transactions', [
            'order_id' => $order->id,
            'type' => 'reversal',
            'points' => -35,
        ]);
        $this->assertSame(0, $loyalty->summaryForUser($buyer)['balance']);
    }

    public function test_member_tiers_progress_and_points_tab_renders_history(): void
    {
        $user = User::factory()->create();
        $loyalty = app(LoyaltyService::class);

        // Member tier (< 500k)
        $order1 = $this->createOrder($user, 'DH-TIER-1', 200000, 'completed', 'paid');
        $loyalty->syncForOrder($order1);
        $summary = $loyalty->summaryForUser($user);
        $this->assertSame('member', $summary['tier_key']);
        $this->assertSame('Hạng Thành viên', $summary['tier_label']);
        $this->assertSame(20, $summary['balance']);
        $this->assertSame(40, $summary['progress_percent']);

        // Silver tier (>= 500k)
        $order2 = $this->createOrder($user, 'DH-TIER-2', 450000, 'completed', 'paid');
        $loyalty->syncForOrder($order2);
        $summary = $loyalty->summaryForUser($user);
        $this->assertSame('silver', $summary['tier_key']);
        $this->assertSame('Hạng Bạc', $summary['tier_label']);
        $this->assertSame(65, $summary['balance']);

        $response = $this->actingAs($user)
            ->get(route('profile.edit', ['tab' => 'points']))
            ->assertOk()
            ->assertSee('Hạng Bạc')
            ->assertSee('65')
            ->assertSee('DH-TIER-1')
            ->assertSee('DH-TIER-2');

        $html = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/id="profile-panel-points"[^>]*\bhidden\b/', $html);
        $this->assertMatchesRegularExpression('/id="profile-panel-overview"[^>]*\bhidden\b/', $html);

        // Gold tier (>= 2,000k)
        $order3 = $this->createOrder($user, 'DH-TIER-3', 1500000, 'completed', 'paid');
        $loyalty->syncForOrder($order3);
        $summary = $loyalty->summaryForUser($user);
        $this->assertSame('gold', $summary['tier_key']);
        $this->assertSame('Hạng Vàng', $summary['tier_label']);
        $this->assertSame(100, $summary['progress_percent']);
        $this->assertNull($summary['next_tier_label']);
    }

    public function test_visiting_profile_syncs_preexisting_completed_paid_orders(): void
    {
        $user = User::factory()->create();
        $order = $this->createOrder($user, 'DH-PRE-01', 120000, 'completed', 'paid');

        $this->assertDatabaseCount('point_transactions', 0);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('12');

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $user->id,
            'order_id' => $order->id,
            'type' => 'earn',
            'points' => 12,
        ]);
    }
}
