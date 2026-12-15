<?php

namespace App\Http\Controllers;

use App\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        $code = DB::transaction(function () use ($cart) {
            $priced = Cart::price($cart, true);
            if (!$priced['available']) {
                return null;
            }

            $code = 'DH-'.strtoupper(Str::random(16));
            $orderId = DB::table('orders')->insertGetId([
                'order_code' => $code,
                'user_id' => auth()->id(),
                'ordered_at' => now(),
                'total_amount' => Cart::decimal($priced['total']),
                'created_at' => now(),
            ]);
            foreach ($priced['items'] as $item) {
                DB::table('order_items')->insert([
                    'order_id' => $orderId,
                    'product_id' => $item['id'],
                    'stock_code' => $item['product']->stock_code,
                    'product_name' => $item['product']->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['product']->unit_price,
                ]);
            }

            return $code;
        });

        if (!$code) {
            return redirect()->route('cart')->with('error', 'Giỏ trống hoặc có món đã ngừng bán.');
        }
        $request->session()->forget('cart');

        return redirect()->route('orders.show', $code);
    }

    public function lookup(Request $request)
    {
        $code = $request->query('code');
        if (!is_string($code) || !DB::table('orders')->where('order_code', strtoupper(trim($code)))->exists()) {
            return redirect()->route('cart')->with('error', 'Không tìm thấy mã đơn hàng.');
        }

        return redirect()->route('orders.show', strtoupper(trim($code)));
    }

    public function show(string $code)
    {
        $order = DB::table('orders')->where('order_code', $code)->firstOrFail();
        $items = DB::table('order_items')->where('order_id', $order->id)->get();

        return view('order', compact('order', 'items'));
    }
}
