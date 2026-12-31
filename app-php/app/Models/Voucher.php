<?php

namespace App\Models;

use App\Cart;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Voucher extends Model
{
    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    public const TYPE_FREESHIP = 'freeship';

    /**
     * @var array<string, string>
     */
    public const TYPE_LABELS = [
        self::TYPE_PERCENT => 'Giảm theo phần trăm (%)',
        self::TYPE_FIXED => 'Giảm tiền cố định',
        self::TYPE_FREESHIP => 'Miễn / giảm phí vận chuyển',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'active' => 'Đang hoạt động',
        'scheduled' => 'Chưa áp dụng',
        'expired' => 'Đã hết hạn',
        'exhausted' => 'Đã hết lượt',
        'inactive' => 'Đã tạm tắt',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'max_discount',
        'min_order_amount',
        'usage_limit',
        'per_user_limit',
        'used_count',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'min_order_amount' => 0,
        'per_user_limit' => 1,
        'used_count' => 0,
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'usage_limit' => 'integer',
            'per_user_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public static function normalizeCode(?string $code): string
    {
        return is_string($code) ? strtoupper(trim($code)) : '';
    }

    /**
     * @return HasMany<VoucherUsage, $this>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(VoucherUsage::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function statusKey(?Carbon $now = null): string
    {
        $now ??= now();

        if (! $this->is_active) {
            return 'inactive';
        }
        if ($this->starts_at !== null && $now->lt($this->starts_at)) {
            return 'scheduled';
        }
        if ($this->expires_at !== null && $now->gt($this->expires_at)) {
            return 'expired';
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return 'exhausted';
        }

        return 'active';
    }

    public function statusLabel(?Carbon $now = null): string
    {
        return self::STATUS_LABELS[$this->statusKey($now)] ?? 'Không xác định';
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    public function benefitLabel(): string
    {
        return match ($this->type) {
            self::TYPE_PERCENT => $this->percentBenefitLabel(),
            self::TYPE_FIXED => 'Giảm '.Cart::display((string) ($this->value ?? '0')),
            self::TYPE_FREESHIP => ($this->value === null || (float) $this->value <= 0)
                ? 'Miễn 100% phí vận chuyển'
                : 'Giảm tối đa '.Cart::display((string) $this->value).' phí vận chuyển',
            default => '',
        };
    }

    private function percentBenefitLabel(): string
    {
        $pct = (float) ($this->value ?? 0);
        $formatted = floor($pct) === $pct
            ? (string) (int) $pct
            : rtrim(rtrim(number_format($pct, 2, ',', '.'), '0'), ',');

        if ($this->max_discount !== null && (float) $this->max_discount > 0) {
            return "Giảm {$formatted}% (tối đa ".Cart::display((string) $this->max_discount).')';
        }

        return "Giảm {$formatted}%";
    }

    public function conditionLabel(): string
    {
        if ((float) ($this->min_order_amount ?? 0) > 0) {
            return 'Đơn tối thiểu '.Cart::display((string) $this->min_order_amount);
        }

        return 'Áp dụng cho mọi đơn hàng';
    }

    public function formattedPeriod(): string
    {
        $start = $this->starts_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i');
        $end = $this->expires_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i');

        if ($start !== null && $end !== null) {
            return "{$start} – {$end}";
        }
        if ($start !== null) {
            return "Từ {$start}";
        }
        if ($end !== null) {
            return "Đến {$end}";
        }

        return 'Không giới hạn thời gian';
    }

    public function formattedUsage(): string
    {
        if ($this->usage_limit === null) {
            return number_format($this->used_count, 0, ',', '.').' / ∞';
        }

        return number_format($this->used_count, 0, ',', '.').' / '.number_format($this->usage_limit, 0, ',', '.');
    }
}
