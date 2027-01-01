<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

class LoyaltyService
{
    public const POINTS_DIVISOR = 10000;

    public const SILVER_THRESHOLD = 500000;

    public const GOLD_THRESHOLD = 2000000;

    public function calculateOrderPoints(Order $order): int
    {
        return max(0, (int) floor((float) $order->total_amount / self::POINTS_DIVISOR));
    }

    public function syncForOrder(Order $order): void
    {
        if (! $order->user_id) {
            return;
        }

        if ($order->status === 'completed' && $order->payment_status === 'paid') {
            $points = $this->calculateOrderPoints($order);

            if ($points > 0) {
                try {
                    PointTransaction::firstOrCreate(
                        ['order_id' => $order->id, 'type' => 'earn'],
                        [
                            'user_id' => $order->user_id,
                            'points' => $points,
                            'note' => 'Tích điểm đơn hàng '.$order->order_code,
                        ]
                    );
                } catch (UniqueConstraintViolationException) {
                    // Concurrent completion already recorded the earn entry.
                }
            }

            return;
        }

        if ($order->payment_status === 'refunded' || $order->status === 'cancelled') {
            $earned = PointTransaction::query()
                ->where('order_id', $order->id)
                ->where('type', 'earn')
                ->first();

            if ($earned) {
                try {
                    PointTransaction::firstOrCreate(
                        ['order_id' => $order->id, 'type' => 'reversal'],
                        [
                            'user_id' => $order->user_id,
                            'points' => -abs($earned->points),
                            'note' => 'Thu hồi điểm đơn hàng '.$order->order_code,
                        ]
                    );
                } catch (UniqueConstraintViolationException) {
                    // Concurrent refund/cancel already recorded the reversal entry.
                }
            }
        }
    }

    public function syncCompletedOrdersForUser(User $user): void
    {
        $orders = $user->orders()
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('point_transactions')
                    ->whereColumn('point_transactions.order_id', 'orders.id')
                    ->where('point_transactions.type', 'earn');
            })
            ->get();

        foreach ($orders as $order) {
            $this->syncForOrder($order);
        }
    }

    /**
     * @return array{
     *     balance: int,
     *     total_earned: int,
     *     completed_orders: int,
     *     completed_spend: float,
     *     tier_key: string,
     *     tier_label: string,
     *     next_tier_label: ?string,
     *     next_tier_target: ?int,
     *     remaining_to_next: float,
     *     progress_percent: int
     * }
     */
    public function summaryForUser(User $user): array
    {
        $balance = max(0, (int) $user->pointTransactions()->sum('points'));
        $totalEarned = (int) $user->pointTransactions()->where('points', '>', 0)->sum('points');

        $completedQuery = $user->orders()
            ->where('status', 'completed')
            ->where('payment_status', 'paid');

        $completedOrders = (clone $completedQuery)->count();
        $completedSpend = (float) ((clone $completedQuery)->sum('total_amount') ?? 0);

        if ($completedSpend >= self::GOLD_THRESHOLD) {
            $tierKey = 'gold';
            $tierLabel = 'Hạng Vàng';
            $nextTierLabel = null;
            $nextTierTarget = null;
            $remainingToNext = 0.0;
            $progressPercent = 100;
        } elseif ($completedSpend >= self::SILVER_THRESHOLD) {
            $tierKey = 'silver';
            $tierLabel = 'Hạng Bạc';
            $nextTierLabel = 'Hạng Vàng';
            $nextTierTarget = self::GOLD_THRESHOLD;
            $remainingToNext = max(0.0, self::GOLD_THRESHOLD - $completedSpend);
            $progressPercent = (int) min(100, round((($completedSpend - self::SILVER_THRESHOLD) / (self::GOLD_THRESHOLD - self::SILVER_THRESHOLD)) * 100));
        } else {
            $tierKey = 'member';
            $tierLabel = 'Hạng Thành viên';
            $nextTierLabel = 'Hạng Bạc';
            $nextTierTarget = self::SILVER_THRESHOLD;
            $remainingToNext = max(0.0, self::SILVER_THRESHOLD - $completedSpend);
            $progressPercent = (int) min(100, round(($completedSpend / self::SILVER_THRESHOLD) * 100));
        }

        return [
            'balance' => $balance,
            'total_earned' => $totalEarned,
            'completed_orders' => $completedOrders,
            'completed_spend' => $completedSpend,
            'tier_key' => $tierKey,
            'tier_label' => $tierLabel,
            'next_tier_label' => $nextTierLabel,
            'next_tier_target' => $nextTierTarget,
            'remaining_to_next' => $remainingToNext,
            'progress_percent' => $progressPercent,
        ];
    }
}
