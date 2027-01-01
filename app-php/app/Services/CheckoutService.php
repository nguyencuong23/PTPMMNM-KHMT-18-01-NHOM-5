<?php

namespace App\Services;

use App\Cart;
use App\DeliveryAreas;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly VoucherService $vouchers,
        private readonly NotificationService $notifications,
    ) {}

    public function place(User $user, array $data, ?array $buyNow = null): string
    {
        return Cart::change($user, function ($cart) use ($user, $data, $buyNow) {
            $key = hash('sha256', $user->id.'|'.$data['checkout_key']);
            $existing = DB::table('orders')->where('user_id', $user->id)->where('checkout_key', $key)->value('order_code');
            if ($existing) {
                return $existing;
            }

            $priced = $buyNow !== null
                ? Cart::priceSingle((int) $buyNow['product_id'], (int) $buyNow['sku_id'], (int) $buyNow['quantity'], $buyNow['quoted_price'] ?? null, true)
                : Cart::price($user, true, only: $data['lines'] ?? null);
            if (! $priced['available'] || ! $priced['items'] || $data['version'] !== $priced['version']) {
                throw ValidationException::withMessages([
                    'version' => $buyNow !== null
                        ? 'Sản phẩm, giá hoặc tồn kho đã thay đổi. Vui lòng kiểm tra lại.'
                        : 'Giỏ hàng, giá hoặc tồn kho đã thay đổi. Vui lòng xem lại giỏ hàng.',
                ]);
            }

            $method = DB::table('shipping_methods')->where('id', $data['shipping_method_id'])->where('is_active', true)->lockForUpdate()->first();
            if (! $method || DeliveryAreas::province($method->province) !== $data['province']
                || ($method->ward !== null && mb_strtolower($method->ward) !== mb_strtolower($data['ward']))) {
                throw ValidationException::withMessages(['shipping_method_id' => 'Phương thức này chưa phục vụ địa chỉ đã nhập.']);
            }

            $fee = (int) round((float) $method->fee * 100);
            if ($fee !== (int) round((float) $data['quoted_fee'] * 100)) {
                throw ValidationException::withMessages(['shipping_method_id' => 'Phí giao hàng vừa thay đổi. Vui lòng xem lại tổng tiền.']);
            }

            $appliedVoucher = null;
            $discountCents = 0;
            if (filled($data['voucher_code'] ?? null)) {
                $redeemed = $this->vouchers->redeemForCheckout(
                    $user,
                    (string) $data['voucher_code'],
                    $priced['total'],
                    $fee,
                    isset($data['quoted_discount']) ? (string) $data['quoted_discount'] : null,
                );
                $appliedVoucher = $redeemed['voucher'];
                $discountCents = $redeemed['discount_cents'];
            }

            $finalTotalCents = max(0, $priced['total'] + $fee - $discountCents);

            $now = now();
            $code = 'DH-'.strtoupper(Str::random(16));
            $states = ['status' => 'pending', 'shipping_status' => 'pending', 'payment_status' => 'unpaid'];
            $timestamps = ['created_at' => $now, 'updated_at' => $now];
            $id = DB::table('orders')->insertGetId(Arr::only($data, [
                'recipient_name', 'phone', 'province', 'ward', 'address', 'note', 'payment_method',
            ]) + $states + $timestamps + [
                'order_code' => $code, 'user_id' => $user->id, 'ordered_at' => $now, 'checkout_key' => $key,
                'shipping_method' => $method->name, 'shipping_fee' => Cart::decimal($fee),
                'voucher_id' => $appliedVoucher?->id,
                'voucher_code' => $appliedVoucher?->code,
                'discount_amount' => Cart::decimal($discountCents),
                'total_amount' => Cart::decimal($finalTotalCents),
            ]);

            if ($appliedVoucher !== null) {
                $this->vouchers->recordUsage($appliedVoucher->id, $user->id, $id, $discountCents);
            }

            foreach ($priced['items'] as $line) {
                $sku = $line['sku'];
                $quantity = $line['quantity'];
                $after = $sku->stock - $quantity;
                $updated = DB::table('skus')->where('id', $sku->id)->where('is_active', true)
                    ->where('stock', $sku->stock)->where('stock', '>=', $quantity)->update(['stock' => $after, 'updated_at' => $now]);
                if (! $updated) {
                    throw ValidationException::withMessages(['version' => 'Tồn kho đã thay đổi. Vui lòng xem lại giỏ hàng.']);
                }
                DB::table('order_items')->insert($timestamps + [
                    'order_id' => $id, 'sku_id' => $sku->id, 'product_id' => $line['id'],
                    'stock_code' => $sku->code, 'product_name' => $line['product']->name, 'variant_label' => $sku->label,
                    'unit' => $sku->unit, 'attributes_json' => $sku->getRawOriginal('attributes_json'),
                    'quantity' => $quantity, 'unit_price' => $sku->unit_price,
                ]);
                DB::table('stock_movements')->insert($timestamps + [
                    'sku_id' => $sku->id, 'user_id' => $user->id, 'order_id' => $id, 'delta' => -$quantity,
                    'stock_before' => $sku->stock, 'stock_after' => $after, 'reason' => 'checkout',
                ]);
            }
            DB::table('order_events')->insert($timestamps + $states + [
                'order_id' => $id, 'user_id' => $user->id, 'note' => 'Khách hàng đặt đơn.',
            ]);
            $this->notifications->notifyOrderPlaced(
                $user->id,
                (int) $id,
                $code,
                Cart::display(Cart::decimal($finalTotalCents)),
            );
            if ($buyNow === null) {
                $cart->whereIn('id', array_column($priced['items'], 'lineId'))->delete();
            }

            return $code;
        });
    }
}
