<?php

namespace App\Services;

use App\Cart;
use App\Models\Order;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoucherService
{
    public static function toCents(string|int|float|null $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        return max(0, (int) round((float) $amount * 100));
    }

    public function calculateDiscountCents(Voucher $voucher, int $subtotalCents, int $shippingFeeCents): int
    {
        $subtotalCents = max(0, $subtotalCents);
        $shippingFeeCents = max(0, $shippingFeeCents);

        return match ($voucher->type) {
            Voucher::TYPE_PERCENT => $this->calculatePercentDiscount($voucher, $subtotalCents),
            Voucher::TYPE_FIXED => min($subtotalCents, self::toCents($voucher->value)),
            Voucher::TYPE_FREESHIP => $this->calculateFreeshipDiscount($voucher, $shippingFeeCents),
            default => 0,
        };
    }

    private function calculatePercentDiscount(Voucher $voucher, int $subtotalCents): int
    {
        $percent = max(0.0, min(100.0, (float) ($voucher->value ?? 0)));
        $raw = (int) round($subtotalCents * ($percent / 100));
        if ($voucher->max_discount !== null && (float) $voucher->max_discount > 0) {
            $raw = min($raw, self::toCents($voucher->max_discount));
        }

        return max(0, min($subtotalCents, $raw));
    }

    private function calculateFreeshipDiscount(Voucher $voucher, int $shippingFeeCents): int
    {
        if ($shippingFeeCents <= 0) {
            return 0;
        }

        if ($voucher->value === null || (float) $voucher->value <= 0) {
            return $shippingFeeCents;
        }

        return max(0, min($shippingFeeCents, self::toCents($voucher->value)));
    }

    /**
     * @return array{ok: bool, error: ?string, discount_cents: int, missing_cents: int}
     */
    public function evaluate(
        Voucher $voucher,
        User $user,
        int $subtotalCents,
        ?int $shippingFeeCents = null,
        ?Carbon $now = null,
        bool $requireShippingForFreeship = false,
    ): array {
        $now ??= now();

        if (! $voucher->is_active) {
            return ['ok' => false, 'error' => 'Mã giảm giá này hiện đang tạm ngưng.', 'discount_cents' => 0, 'missing_cents' => 0];
        }

        if ($voucher->starts_at !== null && $now->lt($voucher->starts_at)) {
            return ['ok' => false, 'error' => 'Mã giảm giá chưa đến thời gian áp dụng.', 'discount_cents' => 0, 'missing_cents' => 0];
        }

        if ($voucher->expires_at !== null && $now->gt($voucher->expires_at)) {
            return ['ok' => false, 'error' => 'Mã giảm giá đã hết hạn sử dụng.', 'discount_cents' => 0, 'missing_cents' => 0];
        }

        if ($voucher->usage_limit !== null && $voucher->used_count >= $voucher->usage_limit) {
            return ['ok' => false, 'error' => 'Mã giảm giá đã hết lượt sử dụng.', 'discount_cents' => 0, 'missing_cents' => 0];
        }

        if ($voucher->per_user_limit !== null) {
            $userUsed = VoucherUsage::query()
                ->where('voucher_id', $voucher->id)
                ->where('user_id', $user->id)
                ->whereNull('released_at')
                ->count();

            if ($userUsed >= $voucher->per_user_limit) {
                return ['ok' => false, 'error' => 'Bạn đã sử dụng hết lượt của mã giảm giá này.', 'discount_cents' => 0, 'missing_cents' => 0];
            }
        }

        $minOrderCents = self::toCents($voucher->min_order_amount);
        if ($minOrderCents > 0 && $subtotalCents < $minOrderCents) {
            $missing = $minOrderCents - $subtotalCents;

            return [
                'ok' => false,
                'error' => 'Đơn hàng cần tối thiểu '.Cart::display(Cart::decimal($minOrderCents))
                    .' (cần mua thêm '.Cart::display(Cart::decimal($missing)).').',
                'discount_cents' => 0,
                'missing_cents' => $missing,
            ];
        }

        if ($voucher->type === Voucher::TYPE_FREESHIP && $requireShippingForFreeship && $shippingFeeCents === null) {
            return [
                'ok' => false,
                'error' => 'Vui lòng chọn địa chỉ và phương thức giao hàng để áp dụng mã miễn phí vận chuyển.',
                'discount_cents' => 0,
                'missing_cents' => 0,
            ];
        }

        $discountCents = $this->calculateDiscountCents($voucher, $subtotalCents, $shippingFeeCents ?? 0);

        return [
            'ok' => true,
            'error' => null,
            'discount_cents' => $discountCents,
            'missing_cents' => 0,
        ];
    }

    /**
     * List active vouchers that are within date window and global quota, annotated for checkout UX.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function availableForCheckout(User $user, int $subtotalCents, ?int $shippingFeeCents = null): Collection
    {
        $now = now();

        $vouchers = Voucher::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now))
            ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
            ->orderByDesc('id')
            ->get();

        if ($vouchers->isEmpty()) {
            return collect();
        }

        $userUsageCounts = VoucherUsage::query()
            ->where('user_id', $user->id)
            ->whereIn('voucher_id', $vouchers->pluck('id'))
            ->whereNull('released_at')
            ->selectRaw('voucher_id, COUNT(*) as cnt')
            ->groupBy('voucher_id')
            ->pluck('cnt', 'voucher_id');

        return $vouchers
            ->map(function (Voucher $voucher) use ($userUsageCounts, $subtotalCents, $shippingFeeCents): ?array {
                $userUsed = (int) ($userUsageCounts[$voucher->id] ?? 0);
                if ($voucher->per_user_limit !== null && $userUsed >= $voucher->per_user_limit) {
                    return null;
                }

                $minOrderCents = self::toCents($voucher->min_order_amount);
                $missingCents = max(0, $minOrderCents - $subtotalCents);
                $eligible = $missingCents === 0;

                $previewCents = $eligible
                    ? $this->calculateDiscountCents($voucher, $subtotalCents, $shippingFeeCents ?? 0)
                    : 0;

                $remainingGlobal = $voucher->usage_limit !== null
                    ? max(0, $voucher->usage_limit - $voucher->used_count)
                    : null;

                return [
                    'voucher' => $voucher,
                    'code' => $voucher->code,
                    'name' => $voucher->name,
                    'description' => $voucher->description,
                    'type' => $voucher->type,
                    'benefit' => $voucher->benefitLabel(),
                    'condition' => $voucher->conditionLabel(),
                    'expires_label' => $voucher->expires_at
                        ? 'HSD: '.$voucher->expires_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i')
                        : 'Không giới hạn ngày',
                    'remaining_uses' => $remainingGlobal,
                    'eligible' => $eligible,
                    'missing_cents' => $missingCents,
                    'missing_label' => $missingCents > 0
                        ? 'Mua thêm '.Cart::display(Cart::decimal($missingCents)).' để áp dụng'
                        : null,
                    'preview_discount_cents' => $previewCents,
                ];
            })
            ->filter()
            ->sort(function (array $a, array $b): int {
                if ($a['eligible'] !== $b['eligible']) {
                    return $a['eligible'] ? -1 : 1;
                }
                if ($a['eligible']) {
                    return $b['preview_discount_cents'] <=> $a['preview_discount_cents'];
                }

                return $a['missing_cents'] <=> $b['missing_cents'];
            })
            ->values();
    }

    /**
     * Lock, validate, and reserve one usage of a voucher inside an active Checkout DB transaction.
     *
     * @return array{voucher: Voucher, discount_cents: int}
     */
    public function redeemForCheckout(
        User $user,
        string $rawCode,
        int $subtotalCents,
        int $shippingFeeCents,
        ?string $quotedDiscount = null,
    ): array {
        $code = Voucher::normalizeCode($rawCode);
        if ($code === '') {
            throw ValidationException::withMessages(['voucher_code' => 'Vui lòng nhập mã giảm giá hợp lệ.']);
        }

        $voucher = Voucher::query()->where('code', $code)->lockForUpdate()->first();
        if (! $voucher) {
            throw ValidationException::withMessages(['voucher_code' => 'Mã giảm giá không tồn tại.']);
        }

        $evaluation = $this->evaluate($voucher, $user, $subtotalCents, $shippingFeeCents, requireShippingForFreeship: true);
        if (! $evaluation['ok']) {
            throw ValidationException::withMessages(['voucher_code' => $evaluation['error']]);
        }

        $discountCents = $evaluation['discount_cents'];
        if ($quotedDiscount !== null && $quotedDiscount !== '' && self::toCents($quotedDiscount) !== $discountCents) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Mức giảm giá vừa thay đổi. Vui lòng áp dụng lại mã giảm giá.',
            ]);
        }

        $updated = DB::table('vouchers')
            ->where('id', $voucher->id)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
            ->update([
                'used_count' => DB::raw('used_count + 1'),
                'updated_at' => now(),
            ]);

        if (! $updated) {
            throw ValidationException::withMessages(['voucher_code' => 'Mã giảm giá vừa hết lượt sử dụng.']);
        }

        return [
            'voucher' => $voucher,
            'discount_cents' => $discountCents,
        ];
    }

    public function recordUsage(int $voucherId, int $userId, int $orderId, int $discountCents): void
    {
        $now = now();
        DB::table('voucher_usages')->insert([
            'voucher_id' => $voucherId,
            'user_id' => $userId,
            'order_id' => $orderId,
            'discount_amount' => Cart::decimal($discountCents),
            'released_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Release voucher quota idempotently when an order is cancelled.
     */
    public function releaseForOrder(Order $order): void
    {
        $usage = DB::table('voucher_usages')
            ->where('order_id', $order->id)
            ->whereNull('released_at')
            ->lockForUpdate()
            ->first();

        if (! $usage) {
            return;
        }

        $now = now();
        DB::table('voucher_usages')
            ->where('id', $usage->id)
            ->whereNull('released_at')
            ->update([
                'released_at' => $now,
                'updated_at' => $now,
            ]);

        $voucher = DB::table('vouchers')->where('id', $usage->voucher_id)->lockForUpdate()->first();
        if ($voucher && (int) $voucher->used_count > 0) {
            DB::table('vouchers')
                ->where('id', $voucher->id)
                ->update([
                    'used_count' => (int) $voucher->used_count - 1,
                    'updated_at' => $now,
                ]);
        }
    }
}
