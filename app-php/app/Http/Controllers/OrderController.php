<?php

namespace App\Http\Controllers;

use App\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\UniqueConstraintViolationException;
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
        $query = Order::query()->where('user_id', $request->user()->id)->with('items.product:id,name');
        if ($this->codeColumn() === 'code') {
            $query->select('id', 'code as order_code', 'total as total_amount', 'created_at as ordered_at');
        }
        $orders = $query->orderByDesc('ordered_at')->orderByDesc('id')->paginate(5);

        $statuses = DB::table('order_cancellations')->whereIn('order_id', $orders->pluck('id'))
            ->pluck('status', 'order_id');

        return view('order-history', compact('orders', 'statuses'));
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
                    'product_name' => $item['product']->displayName(),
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

    private function accessibleOrder(Request $request, string $code, bool $buyerOnly = false): object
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
        abort_unless($ownsOrder || (!$buyerOnly && $user?->is_owner), 404);

        return $order;
    }

    public function cancel(Request $request, string $code)
    {
        $order = $this->accessibleOrder($request, $code, true);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], [
            'reason.required' => 'Vui lòng nhập lý do hủy đơn.',
            'reason.max' => 'Lý do hủy tối đa 500 ký tự.',
        ]);
        try {
            DB::table('order_cancellations')->insert([
                'order_id' => $order->id,
                'reason' => $data['reason'],
                'requested_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException $e) {
            return back()->with('error', 'Đơn hàng này đã có yêu cầu hủy.');
        }

        return redirect()->route('orders.show', $code)->with('status', 'Đã gửi yêu cầu hủy đến quản trị viên.');
    }

    public function cancellations()
    {
        $column = $this->codeColumn();
        $requests = DB::table('order_cancellations as c')
            ->join('orders as o', 'o.id', '=', 'c.order_id')
            ->select('c.*', "o.$column as order_code")
            ->orderByRaw("CASE WHEN c.status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('c.requested_at')->orderByDesc('c.order_id')->paginate(10);

        return view('admin.cancellations', compact('requests'));
    }

    public function review(Request $request, string $id)
    {
        $decision = $request->validate(['decision' => 'required|in:approved,rejected'])['decision'];
        $updated = DB::table('order_cancellations')->where('order_id', $id)
            ->where('status', 'pending')->update([
                'status' => $decision,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        if (!$updated) {
            return back()->with('error', 'Yêu cầu không còn chờ duyệt. Vui lòng kiểm tra lại.');
        }

        return back()->with('status', $decision === 'approved' ? 'Đã hủy đơn hàng.' : 'Đã từ chối yêu cầu hủy.');
    }

    public function show(Request $request, string $code)
    {
        $order = $this->accessibleOrder($request, $code);
        $cancellation = DB::table('order_cancellations')->where('order_id', $order->id)->first();
        $canCancel = !$request->user()?->is_owner || ($order->user_id ?? null) == $request->user()->id;

        $items = OrderItem::with('product:id,name')->where('order_id', $order->id)->get();

        return view('order', compact('order', 'items', 'cancellation', 'canCancel'));
    }
}
