<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderLifecycle;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View|RedirectResponse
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
        $statusFilter = is_string($statusFilter) && in_array($statusFilter, ['active', 'pending', 'approved', 'rejected', 'shipping', 'completed'], true)
            ? $statusFilter
            : 'all';

        if ($statusFilter === 'active') {
            $query->where(function ($sub) {
                $sub->whereNull('orders.status')->orWhereIn('orders.status', ['pending', 'confirmed', 'preparing', 'delivery_failed', 'delivered']);
            })->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('order_cancellations')
                    ->whereColumn('order_cancellations.order_id', 'orders.id')
                    ->whereIn('order_cancellations.status', ['pending', 'approved']);
            });
        } elseif (in_array($statusFilter, ['shipping', 'completed'], true)) {
            $query->where('orders.status', $statusFilter);
        } elseif ($statusFilter === 'approved') {
            $query->where(function ($sub) {
                $sub->where('orders.status', 'cancelled')->orWhereExists(function ($cancellations) {
                    $cancellations->selectRaw('1')->from('order_cancellations')
                        ->whereColumn('order_cancellations.order_id', 'orders.id')
                        ->where('order_cancellations.status', 'approved');
                });
            });
        } elseif (in_array($statusFilter, ['pending', 'rejected'], true)) {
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

    public function lookup(Request $request): RedirectResponse
    {
        $code = $request->query('code');
        if (! is_string($code) || ! DB::table('orders')->where('order_code', strtoupper(trim($code)))->exists()) {
            return redirect()->route('admin')->with('error', 'Không tìm thấy mã đơn hàng.');
        }

        return redirect()->route('orders.show', strtoupper(trim($code)));
    }

    private function accessibleOrder(Request $request, string $code, bool $buyerOnly = false): Order
    {
        $query = Order::query()->where('order_code', $code);
        if ($buyerOnly || ! $request->user()->is_owner) {
            $query->where('user_id', $request->user()->id);
        }

        return $query->firstOrFail();
    }

    public function cancel(Request $request, string $code, OrderLifecycle $lifecycle): RedirectResponse
    {
        $order = $this->accessibleOrder($request, $code, true);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], [
            'reason.required' => 'Vui lòng nhập lý do hủy đơn.',
            'reason.max' => 'Lý do hủy tối đa 500 ký tự.',
        ]);

        try {
            $created = DB::transaction(function () use ($order, $data, $request, $lifecycle) {
                $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
                if (! $lifecycle->buyerCanRequestCancel($locked)) {
                    return false;
                }

                DB::table('order_cancellations')->insert([
                    'order_id' => $locked->id,
                    'reason' => $data['reason'],
                    'requested_at' => now(),
                ]);

                if ($locked->status !== null) {
                    $lifecycle->record($locked, $request->user()->id, 'Đã gửi yêu cầu hủy');
                }

                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return back()->with('error', 'Đơn hàng này đã có yêu cầu hủy.');
        }

        if (! $created) {
            return back()->with('error', 'Đơn hàng không còn đủ điều kiện gửi yêu cầu hủy.');
        }

        return redirect()->route('orders.show', $code)->with('status', 'Đã gửi yêu cầu hủy đến quản trị viên.');
    }

    public function cancellations(): View
    {
        $requests = DB::table('order_cancellations as c')
            ->join('orders as o', 'o.id', '=', 'c.order_id')
            ->select('c.*', 'o.order_code', 'o.status as order_status')
            ->orderByRaw("CASE WHEN c.status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('c.requested_at')->orderByDesc('c.order_id')->paginate(10);

        return view('admin.cancellations', compact('requests'));
    }

    public function review(Request $request, string $id, OrderLifecycle $lifecycle): RedirectResponse
    {
        abort_unless(ctype_digit($id), 404);
        $decision = $request->validate(['decision' => 'required|in:approved,rejected'])['decision'];
        $updated = DB::transaction(function () use ($request, $id, $decision, $lifecycle) {
            $order = Order::query()->lockForUpdate()->findOrFail($id);
            $cancellation = $this->cancellation($order);

            if ($cancellation?->status !== 'pending') {
                return false;
            }

            $actor = $request->user()->id;
            if ($decision === 'approved') {
                $lifecycle->cancel($order, $actor);
                $order->save();
            }

            DB::table('order_cancellations')->where('order_id', $id)->update([
                'status' => $decision,
                'reviewed_by' => $actor,
                'reviewed_at' => now(),
            ]);

            if ($order->status !== null) {
                $lifecycle->record($order, $actor, $decision === 'approved' ? 'Đã duyệt yêu cầu hủy' : 'Đã từ chối yêu cầu hủy');
            }

            return true;
        }, 3);

        if (! $updated) {
            return back()->with('error', 'Yêu cầu không còn chờ duyệt. Vui lòng kiểm tra lại.');
        }

        return back()->with('status', $decision === 'approved' ? 'Đã hủy đơn hàng.' : 'Đã từ chối yêu cầu hủy.');
    }

    public function show(Request $request, string $code, OrderLifecycle $lifecycle): View
    {
        $order = $this->accessibleOrder($request, $code);
        $cancellation = $this->cancellation($order);
        $canCancel = (int) $order->user_id === $request->user()->id
            && $lifecycle->buyerCanRequestCancel($order);
        $items = $order->items()->with('product:id,name')->get();

        return view('order', compact('order', 'items', 'cancellation', 'canCancel'));
    }

    public function sales(Request $request): View
    {
        $filters = $request->validate([
            'code' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', Rule::in(array_keys(Order::STATUS_LABELS))],
        ]);

        $orders = Order::query()
            ->leftJoin('order_cancellations as c', 'c.order_id', '=', 'orders.id')
            ->select('orders.*', 'c.status as cancellation_status')
            ->when(filled($filters['code'] ?? null), fn ($query) => $query->where('orders.order_code', strtoupper(trim($filters['code']))))
            ->when(filled($filters['status'] ?? null), function ($query) use ($filters) {
                $query->where(function ($matching) use ($filters) {
                    $matching->where('orders.status', $filters['status']);
                    if ($filters['status'] === 'cancelled') {
                        $matching->orWhere('c.status', 'approved');
                    }
                });
            })
            ->orderByDesc('orders.ordered_at')->orderByDesc('orders.id')->paginate(20)->withQueryString();

        return view('admin.orders.index', compact('orders', 'filters'));
    }

    public function adminShow(string $code, OrderLifecycle $lifecycle): View
    {
        $order = Order::query()->where('order_code', $code)->firstOrFail();
        $cancellation = $this->cancellation($order);
        $items = $order->items()->with('product:id,name')->get();
        $actions = $lifecycle->actions($order, $cancellation?->status);
        $events = $this->events($order);

        return view('admin.orders.show', compact('order', 'items', 'cancellation', 'actions', 'events'));
    }

    public function update(Request $request, string $code, OrderLifecycle $lifecycle): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(array_keys(OrderLifecycle::ACTIONS))],
            'tracking_code' => ['nullable', 'string', 'max:100'],
            'event_note' => ['required_if:action,'.implode(',', OrderLifecycle::REQUIRES_NOTE), 'nullable', 'string', 'max:500'],
        ], [
            'action.in' => 'Chọn một thao tác hợp lệ.',
            'event_note.required_if' => 'Vui lòng ghi chú lý do hoặc thông tin xác nhận.',
            'event_note.max' => 'Ghi chú tối đa 500 ký tự.',
            'tracking_code.max' => 'Mã vận đơn tối đa 100 ký tự.',
        ]);

        DB::transaction(function () use ($code, $lifecycle, $request, $data) {
            $order = Order::query()->where('order_code', $code)->lockForUpdate()->firstOrFail();
            $lifecycle->apply($order, $data, $request->user()->id, $this->cancellation($order)?->status);
        }, 3);

        return redirect()->route('admin.sales.show', $code)->with('status', 'Đã cập nhật đơn hàng.');
    }

    private function cancellation(Order $order): ?object
    {
        return DB::table('order_cancellations')->where('order_id', $order->id)->first();
    }

    private function events(Order $order): Collection
    {
        return DB::table('order_events as event')
            ->leftJoin('users as actor', 'actor.id', '=', 'event.user_id')
            ->where('event.order_id', $order->id)
            ->orderByDesc('event.id')
            ->get(['event.*', 'actor.name as actor_name']);
    }
}
