<?php

namespace App\Http\Controllers;

use App\Cart;
use App\DeliveryAreas;
use App\Http\Requests\StoreOrderRequest;
use App\Models\UserAddress;
use App\Models\Voucher;
use App\Services\CheckoutService;
use App\Services\VoucherService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function create(Request $request, VoucherService $vouchers)
    {
        $isBuyNow = $request->query('mode') === 'buy_now';
        if ($isBuyNow) {
            $buyNow = $request->session()->get('buy_now');
            if (! is_array($buyNow)) {
                return redirect()->route('home')->with('error', 'Phiên mua ngay đã hết hạn. Vui lòng chọn lại sản phẩm.');
            }
            $priced = Cart::priceSingle((int) $buyNow['product_id'], (int) $buyNow['sku_id'], (int) $buyNow['quantity'], $buyNow['quoted_price'] ?? null);
            if (! $priced['available'] || ! $priced['items']) {
                return redirect()->route('products.show', (int) $buyNow['product_id'])->with('error', 'Sản phẩm, giá hoặc tồn kho vừa thay đổi. Vui lòng kiểm tra lại.');
            }
            $buyNowProductId = (int) $buyNow['product_id'];
        } else {
            $selected = $request->boolean('selected') ? $request->session()->get('cart_selection', []) : null;
            $priced = Cart::price($request->user(), only: $selected);
            if (! $priced['available'] || ! $priced['items']) {
                return redirect()->route('cart')->with('error', 'Vui lòng kiểm tra sản phẩm và số lượng trong giỏ trước khi đặt hàng.');
            }
            $buyNowProductId = null;
        }
        $methods = DB::table('shipping_methods')->where('is_active', true)->orderBy('province')->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'province', 'ward', 'fee']);

        foreach ($methods as $method) {
            $method->province = DeliveryAreas::province($method->province);
        }

        $addresses = $request->user()->addresses()->orderByDesc('is_default')->latest('id')->get();
        $defaultAddress = $addresses->first();
        $availableVouchers = $vouchers->availableForCheckout($request->user(), $priced['total']);

        return view('checkout', [
            'priced' => $priced,
            'methods' => $methods,
            'key' => (string) Str::uuid(),
            'buyNowProductId' => $buyNowProductId,
            'addresses' => $addresses,
            'defaultAddress' => $defaultAddress,
            'vouchers' => $availableVouchers,
        ]);
    }

    public function applyVoucher(Request $request, VoucherService $vouchers): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'checkout_mode' => ['nullable', 'in:cart,buy_now'],
            'lines' => ['nullable', 'array'],
            'lines.*' => ['integer', 'min:1'],
            'shipping_method_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.max' => 'Mã giảm giá tối đa 50 ký tự.',
        ]);

        $isBuyNow = ($validated['checkout_mode'] ?? 'cart') === 'buy_now';
        if ($isBuyNow) {
            $buyNow = $request->session()->get('buy_now');
            if (! is_array($buyNow)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Phiên mua ngay đã hết hạn. Vui lòng chọn lại sản phẩm.',
                ], 422);
            }
            $priced = Cart::priceSingle((int) $buyNow['product_id'], (int) $buyNow['sku_id'], (int) $buyNow['quantity'], $buyNow['quoted_price'] ?? null);
        } else {
            $only = isset($validated['lines']) && $validated['lines'] !== []
                ? array_map('intval', $validated['lines'])
                : null;
            $priced = Cart::price($request->user(), only: $only);
        }

        if (! $priced['available'] || ! $priced['items']) {
            return response()->json([
                'ok' => false,
                'message' => 'Giỏ hàng hoặc tồn kho vừa thay đổi. Vui lòng tải lại trang.',
            ], 422);
        }

        $shippingFeeCents = null;
        if (! empty($validated['shipping_method_id'])) {
            $method = DB::table('shipping_methods')
                ->where('id', (int) $validated['shipping_method_id'])
                ->where('is_active', true)
                ->first(['fee']);
            if ($method) {
                $shippingFeeCents = VoucherService::toCents($method->fee);
            }
        }

        $code = Voucher::normalizeCode($validated['code']);
        $voucher = Voucher::query()->where('code', $code)->first();
        if (! $voucher) {
            return response()->json([
                'ok' => false,
                'message' => 'Mã giảm giá không tồn tại.',
            ], 422);
        }

        $evaluation = $vouchers->evaluate($voucher, $request->user(), $priced['total'], $shippingFeeCents);
        if (! $evaluation['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $evaluation['error'],
            ], 422);
        }

        $discountCents = $evaluation['discount_cents'];
        $discountDecimal = Cart::decimal($discountCents);
        $needsShipping = $voucher->type === Voucher::TYPE_FREESHIP && $shippingFeeCents === null;

        $message = $needsShipping
            ? "Đã chọn mã {$voucher->code}. Chọn địa chỉ và giao hàng để tính mức miễn phí vận chuyển."
            : ($discountCents > 0
                ? "Đã áp dụng mã {$voucher->code} (giảm ".Cart::display($discountDecimal).').'
                : "Đã áp dụng mã {$voucher->code}.");

        return response()->json([
            'ok' => true,
            'code' => $voucher->code,
            'name' => $voucher->name,
            'type' => $voucher->type,
            'benefit' => $voucher->benefitLabel(),
            'discount_cents' => $discountCents,
            'discount_decimal' => $discountDecimal,
            'discount_display' => Cart::display($discountDecimal),
            'needs_shipping' => $needsShipping,
            'message' => $message,
        ]);
    }

    public function store(StoreOrderRequest $request, CheckoutService $service)
    {
        $validated = $request->validated();
        $isBuyNow = ($validated['checkout_mode'] ?? 'cart') === 'buy_now';
        $buyNow = $isBuyNow ? $request->session()->get('buy_now') : null;
        if ($isBuyNow && ! is_array($buyNow)) {
            $key = hash('sha256', $request->user()->id.'|'.$validated['checkout_key']);
            $existing = DB::table('orders')->where('user_id', $request->user()->id)->where('checkout_key', $key)->value('order_code');
            if ($existing) {
                return redirect()->route('orders.show', $existing)->with('status', 'Đã đặt hàng thành công.');
            }

            return redirect()->route('home')->with('error', 'Phiên mua ngay đã hết hạn. Vui lòng chọn lại sản phẩm.');
        }

        try {
            $code = $service->place($request->user(), $validated, $buyNow);
        } catch (QueryException $e) {
            report($e);

            return back()->withInput($request->except('_token'))
                ->with('error', 'Chưa thể xác nhận đơn hàng. Vui lòng thử lại.');
        }

        if ($isBuyNow) {
            $request->session()->forget('buy_now');
        } elseif (isset($validated['lines'])) {
            $remaining = array_values(array_diff(
                $request->session()->get('cart_selection', []),
                array_map('intval', $validated['lines'])
            ));
            $request->session()->put('cart_selection', $remaining);
        } else {
            $request->session()->forget('cart_selection');
        }

        $message = 'Đã đặt hàng thành công.';
        if ($request->boolean('save_address')) {
            try {
                if (! UserAddress::saveDefaultFromCheckout($request->user(), $validated)) {
                    $message = 'Đã đặt hàng thành công. Sổ địa chỉ đã đạt tối đa '.UserAddress::MAX_PER_USER.' mục nên chưa lưu thêm địa chỉ mới.';
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('orders.show', $code)->with('status', $message);
    }
}
