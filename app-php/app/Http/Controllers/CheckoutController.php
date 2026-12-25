<?php

namespace App\Http\Controllers;

use App\Cart;
use App\DeliveryAreas;
use App\Http\Requests\StoreOrderRequest;
use App\Services\CheckoutService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function create(Request $request)
    {
        $selected = $request->boolean('selected') ? $request->session()->get('cart_selection', []) : null;
        $priced = Cart::price($request->user(), only: $selected);
        if (! $priced['available'] || ! $priced['items']) {
            return redirect()->route('cart')->with('error', 'Vui lòng kiểm tra sản phẩm và số lượng trong giỏ trước khi đặt hàng.');
        }
        $methods = DB::table('shipping_methods')->where('is_active', true)->orderBy('province')->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'province', 'ward', 'fee']);

        foreach ($methods as $method) {
            $method->province = DeliveryAreas::province($method->province);
        }

        return view('checkout', ['priced' => $priced, 'methods' => $methods, 'key' => (string) Str::uuid()]);
    }

    public function store(StoreOrderRequest $request, CheckoutService $service)
    {
        try {
            $code = $service->place($request->user(), $request->validated());
        } catch (QueryException $e) {
            report($e);

            return back()->withInput($request->except('_token'))
                ->with('error', 'Chưa thể xác nhận đơn hàng. Vui lòng thử lại.');
        }

        return redirect()->route('orders.show', $code)->with('status', 'Đã đặt hàng thành công.');
    }
}
