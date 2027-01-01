<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderLifecycle
{
    public function __construct(
        private readonly VoucherService $vouchers,
        private readonly LoyaltyService $loyalty,
        private readonly NotificationService $notifications,
    ) {}

    public const ACTIONS = [
        'confirm' => 'Xác nhận đơn',
        'prepare' => 'Bắt đầu chuẩn bị hàng',
        'dispatch' => 'Bàn giao để vận chuyển',
        'deliver' => 'Xác nhận đã giao',
        'delivery_failed' => 'Ghi nhận giao thất bại',
        'complete' => 'Hoàn tất đơn',
        'cancel' => 'Hủy đơn và hoàn tồn',
        'payment_processing' => 'Ghi nhận đang xử lý thanh toán',
        'payment_paid' => 'Xác nhận đã nhận tiền',
        'payment_failed' => 'Ghi nhận thanh toán thất bại',
        'payment_refunded' => 'Xác nhận đã hoàn tiền',
        'tracking' => 'Cập nhật mã vận đơn',
    ];

    public const REQUIRES_NOTE = ['cancel', 'delivery_failed', 'payment_refunded'];

    public const TRACKING_ACTIONS = ['dispatch', 'tracking'];

    private const ADVANCES = [
        'confirm' => ['pending', 'confirmed', 'pending'],
        'prepare' => ['confirmed', 'preparing', 'pending'],
        'deliver' => ['shipping', 'delivered', 'delivered'],
        'delivery_failed' => ['shipping', 'delivery_failed', 'failed'],
    ];

    private const SHIPPING_FOR_STATUS = [
        'pending' => 'pending',
        'confirmed' => 'pending',
        'preparing' => 'pending',
        'shipping' => 'shipping',
        'delivery_failed' => 'failed',
        'delivered' => 'delivered',
        'completed' => 'delivered',
        'cancelled' => 'cancelled',
    ];

    public function actions(Order $order, ?string $cancellationStatus): array
    {
        if ($order->status === null) {
            return [];
        }

        $actions = [];

        if ($cancellationStatus !== 'pending') {
            foreach (self::ADVANCES as $action => [$from]) {
                if ($order->status === $from) {
                    $actions[] = $action;
                }
            }

            if (in_array($order->status, ['preparing', 'delivery_failed'], true)) {
                $actions[] = 'dispatch';
            }

            if ($order->status === 'delivered' && $order->payment_status === 'paid') {
                $actions[] = 'complete';
            }

            if ($this->canCancel($order)) {
                $actions[] = 'cancel';
            }
        }

        if (in_array($order->status, ['shipping', 'delivery_failed', 'delivered'], true)) {
            $actions[] = 'tracking';
        }

        if ($order->status === 'delivered' && $order->payment_status !== 'refunded') {
            if (in_array($order->payment_status, ['unpaid', 'failed'], true)) {
                $actions[] = 'payment_processing';
            }
            if (in_array($order->payment_status, ['unpaid', 'failed', 'processing'], true)) {
                $actions[] = 'payment_paid';
            }
            if (in_array($order->payment_status, ['unpaid', 'processing'], true)) {
                $actions[] = 'payment_failed';
            }
        }

        if ($order->payment_status === 'paid' && in_array($order->status, ['delivery_failed', 'delivered', 'completed'], true)) {
            $actions[] = 'payment_refunded';
        }

        return array_intersect_key(self::ACTIONS, array_flip($actions));
    }

    public function canCancel(Order $order): bool
    {
        return in_array($order->status, [null, 'pending', 'confirmed', 'preparing', 'delivery_failed'], true)
            && ! in_array($order->payment_status, ['paid', 'processing'], true);
    }

    public function buyerCanRequestCancel(Order $order): bool
    {
        return $order->status !== 'delivery_failed' && $this->canCancel($order);
    }

    public function apply(Order $order, array $data, int $actor, ?string $cancellationStatus): void
    {
        $action = $data['action'];
        if (! isset($this->actions($order, $cancellationStatus)[$action])) {
            throw ValidationException::withMessages(['action' => 'Trạng thái đơn đã thay đổi. Hãy kiểm tra lại các thao tác khả dụng.']);
        }

        $previousStatus = (string) ($order->status ?? '');
        $previousPayment = (string) ($order->payment_status ?? '');
        $previousTracking = trim((string) ($order->tracking_code ?? ''));

        if (isset(self::ADVANCES[$action])) {
            [, $order->status, $order->shipping_status] = self::ADVANCES[$action];
        }

        switch ($action) {
            case 'dispatch':
                $order->status = 'shipping';
                $order->shipping_status = 'shipping';
                if (filled($data['tracking_code'] ?? null)) {
                    $order->tracking_code = $data['tracking_code'];
                }
                break;
            case 'tracking':
                $order->tracking_code = $data['tracking_code'] ?? null;
                break;
            case 'complete':
                $order->status = 'completed';
                break;
            case 'cancel':
                $this->cancel($order, $actor);
                break;
            case 'payment_processing':
            case 'payment_paid':
            case 'payment_failed':
            case 'payment_refunded':
                $order->payment_status = substr($action, strlen('payment_'));
                break;
        }

        if ($order->isDirty()) {
            $order->save();
            $this->record($order, $actor, self::ACTIONS[$action], $data['event_note'] ?? null);
            $this->loyalty->syncForOrder($order);
            $this->notifications->notifyOrderUpdated($order, $previousStatus, $previousPayment, $previousTracking);
        }
    }

    public function setStatus(Order $order, string $targetStatus, array $data, int $actor, ?string $cancellationStatus): void
    {
        if ($order->status === null || $cancellationStatus === 'pending') {
            throw ValidationException::withMessages(['status' => 'Không thể đổi trạng thái trực tiếp khi đơn đang chờ duyệt hủy hoặc là đơn lưu trữ.']);
        }

        if (! isset(self::SHIPPING_FOR_STATUS[$targetStatus])) {
            throw ValidationException::withMessages(['status' => 'Trạng thái đơn hàng không hợp lệ.']);
        }

        if ($order->status === 'cancelled' && $targetStatus !== 'cancelled') {
            throw ValidationException::withMessages(['status' => 'Đơn đã hủy và hoàn tồn, không thể mở lại trạng thái khác.']);
        }

        $previousStatus = (string) ($order->status ?? '');
        $previousPayment = (string) ($order->payment_status ?? '');
        $previousTracking = trim((string) ($order->tracking_code ?? ''));

        if ($targetStatus === 'cancelled') {
            if ($order->status !== 'cancelled' && ($order->status === 'completed' || $order->payment_status === 'paid')) {
                throw ValidationException::withMessages(['status' => 'Không thể hủy trực tiếp đơn đã thanh toán hoặc đã hoàn tất.']);
            }
            $alreadyRestored = DB::table('stock_movements')
                ->where('order_id', $order->id)
                ->where('delta', '>', 0)
                ->exists();
            if ($order->status !== 'cancelled' && $order->checkout_key !== null && ! $alreadyRestored) {
                $this->restoreStock($order, $actor);
            }
            $this->vouchers->releaseForOrder($order);
            $order->status = 'cancelled';
            $order->shipping_status = 'cancelled';
        } else {
            $order->status = $targetStatus;
            $order->shipping_status = self::SHIPPING_FOR_STATUS[$targetStatus];
            if (filled($data['tracking_code'] ?? null)) {
                $order->tracking_code = $data['tracking_code'];
            }
        }

        if ($order->isDirty()) {
            $order->save();
            $this->record($order, $actor, 'Đổi trạng thái đơn: '.Order::STATUS_LABELS[$targetStatus], $data['event_note'] ?? null);
            $this->loyalty->syncForOrder($order);
            $this->notifications->notifyOrderUpdated($order, $previousStatus, $previousPayment, $previousTracking);
        }
    }

    public function cancel(Order $order, int $actor): void
    {
        if (! $this->canCancel($order)) {
            throw ValidationException::withMessages(['decision' => 'Đơn không còn đủ điều kiện hủy.']);
        }

        // Legacy orders were created before inventory was managed by SKU.
        if ($order->checkout_key !== null) {
            $this->restoreStock($order, $actor);
        }

        $this->vouchers->releaseForOrder($order);

        $order->status = 'cancelled';
        $order->shipping_status = 'cancelled';
    }

    public function record(Order $order, int $actor, string $action, ?string $note = null): void
    {
        DB::table('order_events')->insert([
            'order_id' => $order->id,
            'user_id' => $actor,
            'status' => $order->status ?? 'unknown',
            'shipping_status' => $order->shipping_status ?? 'unknown',
            'payment_status' => $order->payment_status ?? 'unknown',
            'note' => filled($note) ? $action.' · '.$note : $action,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function restoreStock(Order $order, int $actor): void
    {
        $quantities = $order->items()->selectRaw('sku_id, SUM(quantity) AS quantity')
            ->groupBy('sku_id')->orderBy('sku_id')->get();

        foreach ($quantities as $line) {
            $sku = DB::table('skus')->where('id', $line->sku_id)->lockForUpdate()->first();

            if ($sku === null) {
                throw ValidationException::withMessages(['action' => 'Không tìm thấy SKU của đơn. Hãy kiểm tra kho trước khi hủy.']);
            }

            if ($sku->stock === null) {
                throw ValidationException::withMessages(['action' => 'Tồn kho của SKU chưa xác định. Hãy kiểm tra và cập nhật kho trước khi hủy.']);
            }

            $stock = (int) $sku->stock + $line->quantity;
            DB::table('skus')->where('id', $sku->id)->update(['stock' => $stock, 'updated_at' => now()]);
            DB::table('stock_movements')->insert([
                'sku_id' => $sku->id,
                'user_id' => $actor,
                'order_id' => $order->id,
                'delta' => $line->quantity,
                'stock_before' => $sku->stock,
                'stock_after' => $stock,
                'reason' => 'order_cancelled',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
