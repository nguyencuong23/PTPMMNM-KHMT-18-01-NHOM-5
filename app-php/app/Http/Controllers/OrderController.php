<?php

namespace App\Http\Controllers;

use App\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Sku;
use App\Services\NotificationService;
use App\Services\OrderLifecycle;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

    public function reorder(Request $request, string $code): RedirectResponse
    {
        $order = $this->accessibleOrder($request, $code, true);
        $order->load('items');

        if ($order->items->isEmpty()) {
            return back()->with('error', 'Đơn hàng không có sản phẩm để mua lại.');
        }

        $user = $request->user();

        $result = Cart::change($user, function ($cartItems) use ($order): array {
            $added = 0;
            $unavailable = 0;
            $capped = 0;

            foreach ($order->items as $orderItem) {
                $product = $orderItem->product_id
                    ? Product::query()->lockForUpdate()->find($orderItem->product_id)
                    : null;

                if (! $product || ! $product->is_active) {
                    $unavailable++;

                    continue;
                }

                $skuQuery = $product->skus()->lockForUpdate();
                $sku = $orderItem->sku_id
                    ? (clone $skuQuery)->find($orderItem->sku_id)
                    : null;

                if (! $sku && is_string($orderItem->stock_code) && $orderItem->stock_code !== '') {
                    $sku = (clone $skuQuery)->where('code', $orderItem->stock_code)->first();
                }

                if (! $sku) {
                    $activeSkus = (clone $skuQuery)->where('is_active', true)->get();
                    $sku = $activeSkus->count() === 1 ? $activeSkus->first() : null;
                }

                if (! $sku instanceof Sku || ! $sku->sellable()) {
                    $unavailable++;

                    continue;
                }

                $existing = (clone $cartItems)->where('sku_id', $sku->id)->lockForUpdate()->first();
                $currentQty = (int) ($existing?->quantity ?? 0);
                $limit = min(999, (int) $sku->stock);
                $targetQty = min($limit, $currentQty + max(1, (int) $orderItem->quantity));

                if ($targetQty <= $currentQty) {
                    $capped++;

                    continue;
                }

                if ($targetQty < $currentQty + max(1, (int) $orderItem->quantity)) {
                    $capped++;
                }

                $payload = [
                    'quantity' => $targetQty,
                    'quoted_price' => $sku->unit_price,
                ];

                if ($existing) {
                    $existing->update($payload);
                } else {
                    $cartItems->create($payload + [
                        'product_id' => $product->id,
                        'sku_id' => $sku->id,
                    ]);
                }

                $added++;
            }

            return [$added, $unavailable, $capped];
        });

        [$added, $unavailable, $capped] = $result;

        if ($added === 0) {
            return back()->with('error', 'Không thể mua lại vì các sản phẩm trong đơn đã ngừng bán, hết hàng hoặc giỏ đã đạt mức tồn tối đa.');
        }

        if ($unavailable > 0 || $capped > 0) {
            $notes = [];
            if ($unavailable > 0) {
                $notes[] = "{$unavailable} sản phẩm đã ngừng bán hoặc hết hàng";
            }
            if ($capped > 0) {
                $notes[] = "{$capped} sản phẩm đã được điều chỉnh theo tồn kho hiện tại";
            }

            return redirect()
                ->route('cart')
                ->with('status', "Đã thêm {$added} sản phẩm vào giỏ hàng (".implode('; ', $notes).').');
        }

        return redirect()
            ->route('cart')
            ->with('status', "Đã thêm {$added} sản phẩm từ đơn {$order->order_code} vào giỏ hàng.");
    }

    private function normalizeDateParam(mixed $raw): ?string
    {
        if (! is_string($raw) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return null;
        }
        $date = Carbon::createFromFormat('Y-m-d', $raw);

        return $date && $date->format('Y-m-d') === $raw ? $raw : null;
    }

    private function normalizeAmountParam(mixed $raw): ?float
    {
        if ($raw === null || $raw === '' || ! is_scalar($raw) || ! is_numeric($raw)) {
            return null;
        }
        $value = (float) $raw;

        return $value >= 0 ? $value : null;
    }

    private function normalizeEnumParam(mixed $raw, array $allowed): ?string
    {
        return is_string($raw) && in_array($raw, $allowed, true) ? $raw : null;
    }

    private function normalizePairBounds(mixed &$min, mixed &$max): void
    {
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }
    }

    public function cancellations(Request $request): View
    {
        $dateFrom = $this->normalizeDateParam($request->query('date_from'));
        $dateTo = $this->normalizeDateParam($request->query('date_to'));
        $this->normalizePairBounds($dateFrom, $dateTo);

        $totalMin = $this->normalizeAmountParam($request->query('total_min'));
        $totalMax = $this->normalizeAmountParam($request->query('total_max'));
        $this->normalizePairBounds($totalMin, $totalMax);

        $filters = [
            'code' => is_string($request->query('code')) ? mb_substr(trim($request->query('code')), 0, 32) : null,
            'recipient' => is_string($request->query('recipient')) ? mb_substr(trim($request->query('recipient')), 0, 100) : null,
            'status' => $this->normalizeEnumParam($request->query('status'), ['pending', 'approved', 'rejected']),
            'order_status' => $this->normalizeEnumParam($request->query('order_status'), array_keys(Order::STATUS_LABELS)),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'total_min' => $totalMin,
            'total_max' => $totalMax,
        ];

        $maxTotalAmount = (int) ceil((float) (DB::table('order_cancellations as c')
            ->join('orders as o', 'o.id', '=', 'c.order_id')
            ->max('o.total_amount') ?? 0));

        $requests = DB::table('order_cancellations as c')
            ->join('orders as o', 'o.id', '=', 'c.order_id')
            ->select('c.*', 'o.order_code', 'o.status as order_status', 'o.recipient_name', 'o.total_amount')
            ->when(filled($filters['code'] ?? null), fn ($query) => $query->where('o.order_code', strtoupper(trim($filters['code']))))
            ->when(filled($filters['recipient'] ?? null), function ($query) use ($filters) {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($filters['recipient']));
                $query->whereRaw("o.recipient_name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            })
            ->when(filled($filters['status'] ?? null), fn ($query) => $query->where('c.status', $filters['status']))
            ->when(filled($filters['order_status'] ?? null), fn ($query) => $query->where('o.status', $filters['order_status']))
            ->when(filled($filters['date_from'] ?? null), fn ($query) => $query->where(
                'c.requested_at',
                '>=',
                Carbon::createFromFormat('Y-m-d', $filters['date_from'], 'Asia/Ho_Chi_Minh')->startOfDay()->utc()
            ))
            ->when(filled($filters['date_to'] ?? null), fn ($query) => $query->where(
                'c.requested_at',
                '<=',
                Carbon::createFromFormat('Y-m-d', $filters['date_to'], 'Asia/Ho_Chi_Minh')->endOfDay()->utc()
            ))
            ->when(filled($filters['total_min'] ?? null), fn ($query) => $query->where('o.total_amount', '>=', (float) $filters['total_min']))
            ->when(filled($filters['total_max'] ?? null), fn ($query) => $query->where('o.total_amount', '<=', (float) $filters['total_max']))
            ->orderByRaw("CASE WHEN c.status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('c.requested_at')->orderByDesc('c.order_id')->paginate(10)->withQueryString();

        return view('admin.cancellations', compact('requests', 'filters', 'maxTotalAmount'));
    }

    public function review(Request $request, string $id, OrderLifecycle $lifecycle, NotificationService $notifications): RedirectResponse
    {
        abort_unless(ctype_digit($id), 404);
        $decision = $request->validate(['decision' => 'required|in:approved,rejected'])['decision'];
        $updated = DB::transaction(function () use ($request, $id, $decision, $lifecycle, $notifications) {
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

            $notifications->notifyCancellationReviewed($order, $decision);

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
        $dateFrom = $this->normalizeDateParam($request->query('date_from'));
        $dateTo = $this->normalizeDateParam($request->query('date_to'));
        $this->normalizePairBounds($dateFrom, $dateTo);

        $totalMin = $this->normalizeAmountParam($request->query('total_min'));
        $totalMax = $this->normalizeAmountParam($request->query('total_max'));
        $this->normalizePairBounds($totalMin, $totalMax);

        $filters = [
            'code' => is_string($request->query('code')) ? mb_substr(trim($request->query('code')), 0, 32) : null,
            'recipient' => is_string($request->query('recipient')) ? mb_substr(trim($request->query('recipient')), 0, 100) : null,
            'status' => $this->normalizeEnumParam($request->query('status'), array_keys(Order::STATUS_LABELS)),
            'payment_status' => $this->normalizeEnumParam($request->query('payment_status'), array_keys(Order::PAYMENT_LABELS)),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'total_min' => $totalMin,
            'total_max' => $totalMax,
        ];

        $maxTotalAmount = (int) ceil((float) (Order::query()->max('total_amount') ?? 0));

        $orders = Order::query()
            ->leftJoin('order_cancellations as c', 'c.order_id', '=', 'orders.id')
            ->select('orders.*', 'c.status as cancellation_status')
            ->when(filled($filters['code'] ?? null), fn ($query) => $query->where('orders.order_code', strtoupper(trim($filters['code']))))
            ->when(filled($filters['recipient'] ?? null), function ($query) use ($filters) {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($filters['recipient']));
                $query->whereRaw("orders.recipient_name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            })
            ->when(filled($filters['status'] ?? null), function ($query) use ($filters) {
                $query->where(function ($matching) use ($filters) {
                    $matching->where('orders.status', $filters['status']);
                    if ($filters['status'] === 'cancelled') {
                        $matching->orWhere('c.status', 'approved');
                    }
                });
            })
            ->when(filled($filters['payment_status'] ?? null), fn ($query) => $query->where('orders.payment_status', $filters['payment_status']))
            ->when(filled($filters['date_from'] ?? null), fn ($query) => $query->where(
                'orders.ordered_at',
                '>=',
                Carbon::createFromFormat('Y-m-d', $filters['date_from'], 'Asia/Ho_Chi_Minh')->startOfDay()->utc()
            ))
            ->when(filled($filters['date_to'] ?? null), fn ($query) => $query->where(
                'orders.ordered_at',
                '<=',
                Carbon::createFromFormat('Y-m-d', $filters['date_to'], 'Asia/Ho_Chi_Minh')->endOfDay()->utc()
            ))
            ->when(filled($filters['total_min'] ?? null), fn ($query) => $query->where('orders.total_amount', '>=', (float) $filters['total_min']))
            ->when(filled($filters['total_max'] ?? null), fn ($query) => $query->where('orders.total_amount', '<=', (float) $filters['total_max']))
            ->orderByDesc('orders.ordered_at')->orderByDesc('orders.id')->paginate(20)->withQueryString();

        return view('admin.orders.index', compact('orders', 'filters', 'maxTotalAmount'));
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
        $requiresNote = in_array($request->input('action'), OrderLifecycle::REQUIRES_NOTE, true)
            || (! filled($request->input('action')) && in_array($request->input('status'), ['cancelled', 'delivery_failed'], true));

        $data = $request->validate([
            'action' => ['nullable', 'required_without:status', Rule::in(array_keys(OrderLifecycle::ACTIONS))],
            'status' => ['nullable', 'required_without:action', Rule::in(array_keys(Order::STATUS_LABELS))],
            'tracking_code' => ['nullable', 'string', 'max:100'],
            'event_note' => array_values(array_filter([$requiresNote ? 'required' : 'nullable', 'string', 'max:500'])),
        ], [
            'action.in' => 'Chọn một thao tác hợp lệ.',
            'action.required_without' => 'Chọn trạng thái đơn hàng hoặc một thao tác.',
            'status.in' => 'Chọn một trạng thái đơn hàng hợp lệ.',
            'status.required_without' => 'Chọn trạng thái đơn hàng hoặc một thao tác.',
            'event_note.required' => 'Vui lòng ghi chú lý do hoặc thông tin xác nhận.',
            'event_note.max' => 'Ghi chú tối đa 500 ký tự.',
            'tracking_code.max' => 'Mã vận đơn tối đa 100 ký tự.',
        ]);

        DB::transaction(function () use ($code, $lifecycle, $request, $data) {
            $order = Order::query()->where('order_code', $code)->lockForUpdate()->firstOrFail();
            $cancellationStatus = $this->cancellation($order)?->status;
            if (filled($data['action'] ?? null)) {
                $lifecycle->apply($order, $data, $request->user()->id, $cancellationStatus);
            } else {
                $lifecycle->setStatus($order, $data['status'], $data, $request->user()->id, $cancellationStatus);
            }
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
