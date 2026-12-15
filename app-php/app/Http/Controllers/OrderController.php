<?php

namespace App\Http\Controllers;

use App\Cart;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    private function codeColumn(): string
    {
        return Schema::hasColumn('orders', 'order_code') ? 'order_code' : 'code';
    }

    public function index(Request $request)
    {
        $query = Order::query()->where('user_id', $request->user()->id)->with('items');
        if ($this->codeColumn() === 'code') {
            $query->select('id', 'code as order_code', 'total as total_amount', 'created_at as ordered_at');
        }
        $orders = $query->orderByDesc('ordered_at')->orderByDesc('id')->paginate(5);

        return view('order-history', compact('orders'));
    }

    public function store(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        $column = $this->codeColumn();
        $legacy = $column === 'code';
        $hasOwner = !$legacy || Schema::hasColumn('orders', 'user_id');
        $code = DB::transaction(function () use ($cart, $legacy, $hasOwner) {
            $priced = Cart::price($cart, true);
            if (!$priced['available']) {
                return null;
            }

            $code = 'DH-'.strtoupper(Str::random(16));
            $total = Cart::decimal($priced['total']);
            $orderId = DB::table('orders')->insertGetId($legacy ? [
                'code' => $code,
                ...($hasOwner ? ['user_id' => auth()->id()] : []),
                'total' => $total,
                'created_at' => now(),
            ] : [
                'order_code' => $code,
                'user_id' => auth()->id(),
                'ordered_at' => now(),
                'total_amount' => $total,
                'created_at' => now(),
            ]);
            foreach ($priced['items'] as $item) {
                DB::table('order_items')->insert([
                    'order_id' => $orderId,
                    'product_id' => $item['id'],
                    ...($legacy ? [] : ['stock_code' => $item['product']->stock_code]),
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
        if (!$hasOwner) {
            // Older orders have no user_id. Bind access to this session and account.
            $request->session()->put("legacy_orders.$code", (string) (auth()->id() ?? 'guest'));
        } elseif (!$request->user()) {
            $request->session()->push('guest_orders', $code);
        }

        return redirect()->route('orders.show', $code);
    }

    public function lookup(Request $request)
    {
        $code = $request->query('code');
        if (!is_string($code) || !DB::table('orders')->where($this->codeColumn(), strtoupper(trim($code)))->exists()) {
            return redirect()->route('admin')->with('error', 'Không tìm thấy mã đơn hàng.');
        }

        return redirect()->route('orders.show', strtoupper(trim($code)));
    }

    public function show(Request $request, string $code)
    {
        $column = $this->codeColumn();
        $query = DB::table('orders')->where($column, $code);
        if ($column === 'code') {
            $query->select('orders.*', 'code as order_code', 'created_at as ordered_at', 'total as total_amount');
        }
        $order = $query->firstOrFail();
        $user = $request->user();
        if ($column === 'code' && !isset($order->user_id)) {
            $ownsOrder = $request->session()->get("legacy_orders.$order->order_code") === (string) ($user?->id ?? 'guest')
                || in_array($order->order_code, $request->session()->get('guest_orders', []), true);
        } else {
            $ownsOrder = $order->user_id !== null
                ? $user && $user->id === (int) $order->user_id
                : in_array($order->order_code, $request->session()->get('guest_orders', []), true);
        }
        abort_unless($user?->is_owner || $ownsOrder, 404);

        $items = DB::table('order_items')->where('order_id', $order->id)->get();

        return view('order', compact('order', 'items'));
    }
}
