<?php

namespace App\Services;

use App\Models\Order;
use App\Models\UserNotification;
use Illuminate\Support\Str;

class NotificationService
{
    public function notifyOrderPlaced(int $userId, int $orderId, string $orderCode, string $formattedTotal): void
    {
        $this->create(
            userId: $userId,
            orderId: $orderId,
            type: 'order_placed',
            title: "Đặt đơn {$orderCode} thành công",
            body: "Đơn hàng {$orderCode} ({$formattedTotal}) đã được ghi nhận và đang chờ cửa hàng xác nhận.",
            actionUrl: route('orders.show', $orderCode, false),
        );
    }

    public function notifyOrderUpdated(
        Order $order,
        string $previousStatus,
        string $previousPaymentStatus,
        string $previousTrackingCode = '',
    ): void {
        if (! $order->user_id) {
            return;
        }

        $code = (string) $order->order_code;
        $actionUrl = route('orders.show', $code, false);
        $currentStatus = (string) ($order->status ?? '');
        $currentPayment = (string) ($order->payment_status ?? '');
        $currentTracking = trim((string) ($order->tracking_code ?? ''));

        if ($currentStatus !== $previousStatus) {
            [$type, $title, $body] = match ($currentStatus) {
                'confirmed' => [
                    'order_confirmed',
                    "Đơn {$code} đã được xác nhận",
                    "Cửa hàng đã xác nhận đơn hàng {$code} và sẽ sớm chuẩn bị hàng.",
                ],
                'preparing' => [
                    'order_preparing',
                    "Đơn {$code} đang được chuẩn bị",
                    "Nhân viên đang đóng gói các sản phẩm trong đơn {$code}.",
                ],
                'shipping' => [
                    'order_shipping',
                    "Đơn {$code} đang được giao",
                    $currentTracking !== ''
                        ? "Đơn hàng {$code} đã bàn giao vận chuyển (mã vận đơn: {$currentTracking})."
                        : "Đơn hàng {$code} đã được bàn giao cho đơn vị vận chuyển.",
                ],
                'delivered' => [
                    'order_delivered',
                    "Đơn {$code} đã giao hàng",
                    "Đơn hàng {$code} đã được giao tới địa chỉ nhận. Vui lòng kiểm tra sản phẩm.",
                ],
                'delivery_failed' => [
                    'order_delivery_failed',
                    "Đơn {$code} giao chưa thành công",
                    "Đơn vị vận chuyển chưa giao được đơn {$code}. Vui lòng theo dõi chi tiết đơn hàng.",
                ],
                'completed' => $this->completedMessage($order, $code),
                'cancelled' => [
                    'order_cancelled',
                    "Đơn {$code} đã bị hủy",
                    "Đơn hàng {$code} đã chuyển sang trạng thái đã hủy.",
                ],
                default => [
                    'order_updated',
                    "Cập nhật đơn {$code}",
                    "Trạng thái đơn hàng {$code} đã được cập nhật.",
                ],
            };

            $this->create((int) $order->user_id, (int) $order->id, $type, $title, $body, $actionUrl);

            return;
        }

        if ($currentPayment !== $previousPaymentStatus && in_array($currentPayment, ['paid', 'refunded'], true)) {
            if ($currentPayment === 'paid') {
                $this->create(
                    (int) $order->user_id,
                    (int) $order->id,
                    'payment_paid',
                    "Đã xác nhận thanh toán đơn {$code}",
                    "Cửa hàng đã ghi nhận thanh toán cho đơn hàng {$code}.",
                    $actionUrl,
                );
            } else {
                $this->create(
                    (int) $order->user_id,
                    (int) $order->id,
                    'payment_refunded',
                    "Đã hoàn tiền đơn {$code}",
                    "Khoản thanh toán của đơn hàng {$code} đã được xác nhận hoàn tiền.",
                    $actionUrl,
                );
            }

            return;
        }

        if ($currentTracking !== $previousTrackingCode && $currentTracking !== '') {
            $this->create(
                (int) $order->user_id,
                (int) $order->id,
                'tracking_updated',
                "Cập nhật mã vận đơn {$code}",
                "Mã vận đơn mới cho đơn {$code} là {$currentTracking}.",
                $actionUrl,
            );
        }
    }

    public function notifyCancellationReviewed(Order $order, string $decision): void
    {
        if (! $order->user_id) {
            return;
        }

        $code = (string) $order->order_code;
        $actionUrl = route('orders.show', $code, false);

        if ($decision === 'approved') {
            $this->create(
                (int) $order->user_id,
                (int) $order->id,
                'cancel_approved',
                "Yêu cầu hủy đơn {$code} đã được duyệt",
                "Cửa hàng đã chấp nhận yêu cầu hủy đơn {$code}.",
                $actionUrl,
            );

            return;
        }

        $this->create(
            (int) $order->user_id,
            (int) $order->id,
            'cancel_rejected',
            "Yêu cầu hủy đơn {$code} bị từ chối",
            "Yêu cầu hủy đơn {$code} chưa được chấp nhận. Vui lòng xem chi tiết đơn hàng.",
            $actionUrl,
        );
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function completedMessage(Order $order, string $code): array
    {
        $earned = $order->payment_status === 'paid'
            ? (int) floor(max(0, (float) $order->total_amount) / LoyaltyService::POINTS_DIVISOR)
            : 0;

        $body = $earned > 0
            ? "Đơn hàng {$code} đã hoàn tất. Bạn vừa được cộng +{$earned} điểm thưởng."
            : "Đơn hàng {$code} đã hoàn tất. Cảm ơn bạn đã mua sắm tại Tiệm Thiết Yếu.";

        return [
            'order_completed',
            "Đơn {$code} đã hoàn tất",
            $body,
        ];
    }

    private function create(
        int $userId,
        int $orderId,
        string $type,
        string $title,
        string $body,
        string $actionUrl,
    ): void {
        UserNotification::query()->create([
            'user_id' => $userId,
            'order_id' => $orderId,
            'type' => Str::limit($type, 32, ''),
            'title' => Str::limit($title, 160, ''),
            'body' => Str::limit($body, 500, ''),
            'action_url' => Str::limit($actionUrl, 255, ''),
        ]);
    }
}
