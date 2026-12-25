<?php

namespace App\Http\Controllers;

use App\Cart;
use App\DeliveryAreas;
use App\Http\Requests\StoreOrderRequest;
use App\Models\UserAddress;
use App\Services\CheckoutService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function create(Request $request)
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

        return view('checkout', [
            'priced' => $priced,
            'methods' => $methods,
            'key' => (string) Str::uuid(),
            'buyNowProductId' => $buyNowProductId,
            'addresses' => $addresses,
            'defaultAddress' => $defaultAddress,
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
