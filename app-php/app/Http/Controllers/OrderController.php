<?php

namespace App\Http\Controllers;

use App\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->orders();
        if ($request->has('code')) {
            $code = $request->query('code');
            $match = is_string($code) ? $query->where('order_code', strtoupper(trim($code)))->value('order_code') : null;

            return $match
                ? redirect()->route('orders.show', $match)
                : redirect()->route('orders.index')->with('error', 'Không tìm thấy mã đơn hàng trong đơn mua của bạn.');
        }

        $statusFilter = $request->query('status');
        $statusFilter = is_string($statusFilter) && in_array($statusFilter, ['active', 'pending', 'approved', 'rejected'], true)
            ? $statusFilter
            : 'all';

        if ($statusFilter === 'active') {
            $query->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('order_cancellations')
                    ->whereColumn('order_cancellations.order_id', 'orders.id')
                    ->whereIn('order_cancellations.status', ['pending', 'approved']);
            });
        } elseif (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $query->whereExists(function ($sub) use ($statusFilter) {
                $sub->select(DB::raw(1))
                    ->from('order_cancellations')
                    ->whereColumn('order_cancellations.order_id', 'orders.id')
                    ->where('order_cancellations.status', $statusFilter);
            });
        }

        $orders = $query->with('items.product:id,name')->orderByDesc('ordered_at')->orderByDesc('id')->paginate(5)->withQueryString();
        if ($orders->currentPage() > $orders->lastPage()) {
            $params = array_filter([
                'status' => $statusFilter !== 'all' ? $statusFilter : null,
                'page' => $orders->lastPage() > 1 ? $orders->lastPage() : null,
            ], fn ($v): bool => $v !== null);

            return redirect()->route('orders.index', $params);
        }

        $statuses = DB::table('order_cancellations')->whereIn('order_id', $orders->pluck('id'))
            ->pluck('status', 'order_id');

        return view('order-history', compact('orders', 'statuses', 'statusFilter'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $code = Cart::change($user, function ($items) use ($user, $request) {
            $priced = Cart::price($user, true);
            if (!$priced['available']) {
                return null;
            }

            if ($request->input('version') !== $priced['version']) {
                return false;
            }

            $code = 'DH-'.strtoupper(Str::random(16));
            $orderId = DB::table('orders')->insertGetId([
                'order_code' => $code,
                'user_id' => $user->id,
                'ordered_at' => now(),
                'total_amount' => Cart::decimal($priced['total']),
                'created_at' => now(),
            ]);
            foreach ($priced['items'] as $item) {
                $item['product']->decrement('stock_quantity', $item['quantity']);
                DB::table('order_items')->insert([
                    'order_id' => $orderId,
                    'product_id' => $item['id'],
                    'stock_code' => $item['product']->stock_code,
                    'product_name' => $item['product']->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['product']->unit_price,
                ]);
            }

            $items->delete();

            return $code;
        });

        if ($code === false) {
            return redirect()->route('cart')->with('error', 'Giỏ hàng hoặc giá đã thay đổi. Vui lòng kiểm tra lại trước khi xác nhận.');
        }
        if (!$code) {
            return redirect()->route('cart')->with('error', 'Giỏ trống, có món đã ngừng bán hoặc không đủ hàng. Vui lòng kiểm tra giỏ hàng.');
        }

        return redirect()->route('orders.show', $code);
    }

    public function lookup(Request $request)
    {
        $code = $request->query('code');
        if (!is_string($code) || !DB::table('orders')->where('order_code', strtoupper(trim($code)))->exists()) {
            return redirect()->route('admin')->with('error', 'Không tìm thấy mã đơn hàng.');
        }

        return redirect()->route('orders.show', strtoupper(trim($code)));
    }

    private function accessibleOrder(Request $request, string $code, bool $buyerOnly = false): Order
    {
        $query = Order::query()->where('order_code', $code);
        if ($buyerOnly || !$request->user()->is_owner) {
            $query->where('user_id', $request->user()->id);
        }

        return $query->firstOrFail();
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
        $requests = DB::table('order_cancellations as c')
            ->join('orders as o', 'o.id', '=', 'c.order_id')
            ->select('c.*', 'o.order_code')
            ->orderByRaw("CASE WHEN c.status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('c.requested_at')->orderByDesc('c.order_id')->paginate(10);

        return view('admin.cancellations', compact('requests'));
    }

    public function review(Request $request, string $id)
    {
        $decision = $request->validate(['decision' => 'required|in:approved,rejected'])['decision'];
        $updated = DB::transaction(function () use ($id, $decision, $request) {
            $updated = DB::table('order_cancellations')->where('order_id', $id)
                ->where('status', 'pending')->update([
                    'status' => $decision,
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                ]);
            if ($updated && $decision === 'approved') {
                foreach (OrderItem::where('order_id', $id)->whereNotNull('product_id')->get() as $item) {
                    DB::table('products')->where('id', $item->product_id)->increment('stock_quantity', $item->quantity);
                }
            }

            return $updated;
        }, 3);
        if (!$updated) {
            return back()->with('error', 'Yêu cầu không còn chờ duyệt. Vui lòng kiểm tra lại.');
        }

        return back()->with('status', $decision === 'approved' ? 'Đã hủy đơn hàng.' : 'Đã từ chối yêu cầu hủy.');
    }

    public function show(Request $request, string $code)
    {
        $order = $this->accessibleOrder($request, $code);
        $cancellation = DB::table('order_cancellations')->where('order_id', $order->id)->first();
        $canCancel = (int) $order->user_id === $request->user()->id;

        $items = OrderItem::with('product:id,name')->where('order_id', $order->id)->get();

        return view('order', compact('order', 'items', 'cancellation', 'canCancel'));
    }
}
