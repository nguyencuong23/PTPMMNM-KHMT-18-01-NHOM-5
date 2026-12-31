<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUS_LABELS = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'preparing' => 'Đang chuẩn bị',
        'shipping' => 'Đang giao',
        'delivery_failed' => 'Giao thất bại',
        'delivered' => 'Đã giao',
        'completed' => 'Hoàn tất',
        'cancelled' => 'Đã hủy',
    ];

    public const SHIPPING_LABELS = [
        'pending' => 'Chưa bàn giao',
        'shipping' => 'Đang giao',
        'delivered' => 'Đã giao',
        'failed' => 'Giao thất bại',
        'cancelled' => 'Đã hủy',
    ];

    public const PAYMENT_LABELS = [
        'unpaid' => 'Chưa thanh toán',
        'processing' => 'Đang xử lý',
        'paid' => 'Đã thanh toán',
        'failed' => 'Thanh toán thất bại',
        'refunded' => 'Đã hoàn tiền',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_code',
        'user_id',
        'total_amount',
        'ordered_at',
        'checkout_key',
        'status',
        'shipping_status',
        'payment_status',
        'payment_method',
        'recipient_name',
        'phone',
        'province',
        'ward',
        'address',
        'note',
        'shipping_method',
        'shipping_fee',
        'tracking_code',
        'voucher_id',
        'voucher_code',
        'discount_amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'ordered_at' => 'datetime',
            'shipping_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return BelongsTo<Voucher, $this>
     */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    /**
     * @return HasOne<VoucherUsage, $this>
     */
    public function voucherUsage(): HasOne
    {
        return $this->hasOne(VoucherUsage::class);
    }

    public function getRouteKeyName(): string
    {
        return 'order_code';
    }

    public function formattedOrderedAt(): string
    {
        return $this->ordered_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') ?? '';
    }

    public function formattedTotalAmount(): string
    {
        return InvoiceItem::formatMoney($this->total_amount).' VNĐ';
    }

    public function statusLabel(?string $cancellationStatus = null): string
    {
        if ($cancellationStatus === 'approved') {
            return self::STATUS_LABELS['cancelled'];
        }

        return self::STATUS_LABELS[$this->status] ?? 'Đơn lưu trữ';
    }

    public function shippingLabel(): string
    {
        return self::SHIPPING_LABELS[$this->shipping_status] ?? 'Chưa ghi nhận';
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_LABELS[$this->payment_status] ?? 'Chưa ghi nhận';
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'cod' => 'Thanh toán khi nhận hàng (COD)',
            'bank_transfer' => 'Chuyển khoản ngân hàng',
            default => 'Chưa ghi nhận',
        };
    }
}
