@extends('layouts.owner')

@section('title', 'Quản lý đơn '.$order->order_code)

@push('scripts')
    <link rel="stylesheet" href="{{ asset('orders.css') }}?v={{ filemtime(public_path('orders.css')) }}">
@endpush

@section('content')
<x-admin-shell>
    <div class="admin-header">
        <div>
            <h1>Đơn {{ $order->order_code }}</h1>
            <p class="muted">Đặt lúc {{ $order->formattedOrderedAt() }}</p>
        </div>
        <a class="button button-outline" href="{{ route('admin.sales.index') }}">Danh sách đơn</a>
    </div>
    <div class="order-workflow">
        @if ($cancellation?->status === 'pending')
            <section class="order-panel" aria-labelledby="review-order-title">
                <h2 id="review-order-title">Duyệt yêu cầu hủy</h2>
                <p>{{ $cancellation->reason }}</p>
                <form class="order-actions" method="post" action="{{ route('admin.cancellations.review', $order->id) }}">
                    @csrf
                    @method('PATCH')
                    <button class="button" name="decision" value="approved">Duyệt hủy đơn</button>
                    <button class="button button-outline" name="decision" value="rejected">Từ chối</button>
                </form>
                @error('decision') <p class="order-error">{{ $message }}</p> @enderror
            </section>
        @endif

        @if ($order->status !== null && ($cancellation?->status !== 'pending' || $actions))
            <section class="order-panel" aria-labelledby="update-order-title">
                <h2 id="update-order-title">Cập nhật đơn hàng</h2>
                <form class="order-form" method="post" action="{{ route('admin.sales.update', $order->order_code) }}">
                    @csrf
                    @method('PATCH')
                    @if ($cancellation?->status !== 'pending')
                        <div class="field">
                            <label for="sales-status">Trạng thái đơn hàng</label>
                            <select class="choice" name="status" id="sales-status" @if($errors->has('status')) aria-invalid="true" aria-describedby="sales-status-error" @endif>
                                @foreach (App\Models\Order::STATUS_LABELS as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $order->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status') <p id="sales-status-error" class="order-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    @if ($actions)
                        <div class="field">
                            <label for="sales-action">Thao tác</label>
                            <select class="choice" name="action" id="sales-action" @if($errors->has('action')) aria-invalid="true" aria-describedby="sales-action-error" @endif>
                                <option value="">Chọn thao tác</option>
                                @foreach ($actions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('action') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('action') <p id="sales-action-error" class="order-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    @if ($cancellation?->status !== 'pending' || array_intersect(array_keys($actions), App\Services\OrderLifecycle::TRACKING_ACTIONS))
                        <div class="field">
                            <label for="sales-tracking-code">Mã vận đơn</label>
                            <input name="tracking_code" id="sales-tracking-code" maxlength="100"
                                value="{{ old('tracking_code', $order->tracking_code) }}"
                                aria-describedby="sales-tracking-hint{{ $errors->has('tracking_code') ? ' sales-tracking-error' : '' }}"
                                @if($errors->has('tracking_code')) aria-invalid="true" @endif>
                            <small id="sales-tracking-hint">Áp dụng khi bàn giao vận chuyển, đổi trạng thái hoặc cập nhật mã vận đơn.</small>
                            @error('tracking_code') <p id="sales-tracking-error" class="order-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div class="field">
                        <label for="sales-event-note">Ghi chú xử lý</label>
                        <textarea id="sales-event-note" name="event_note" rows="3" maxlength="500"
                            aria-describedby="sales-note-hint{{ $errors->has('event_note') ? ' sales-note-error' : '' }}"
                            @if($errors->has('event_note')) aria-invalid="true" @endif>{{ old('event_note') }}</textarea>
                        <small id="sales-note-hint">Bắt buộc khi hủy đơn, ghi nhận giao thất bại hoặc xác nhận đã hoàn tiền.</small>
                        @error('event_note') <p id="sales-note-error" class="order-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="order-actions"><button class="button">Lưu cập nhật</button></div>
                </form>
            </section>
        @elseif ($errors->has('action') || $errors->has('status'))
            <p class="order-error">{{ $errors->first('action') ?: $errors->first('status') }}</p>
        @endif

        @include('order-details')

        <section class="order-panel" aria-labelledby="sales-history">
            <h2 id="sales-history">Lịch sử xử lý</h2>
            <ol class="order-event-list">
                @forelse ($events as $event)
                    <li>
                        <strong>{{ $event->note ?? 'Cập nhật trạng thái' }}</strong>
                        <p class="muted">
                            {{ \Carbon\Carbon::parse($event->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}
                            @if($event->actor_name) · {{ $event->actor_name }} @endif
                        </p>
                        <p class="muted">
                            {{ App\Models\Order::STATUS_LABELS[$event->status] ?? 'Đơn lưu trữ' }}
                            · {{ App\Models\Order::SHIPPING_LABELS[$event->shipping_status] ?? 'Vận chuyển chưa ghi nhận' }}
                            · {{ App\Models\Order::PAYMENT_LABELS[$event->payment_status] ?? 'Thanh toán chưa ghi nhận' }}
                        </p>
                    </li>
                @empty
                    <li><strong>Đặt hàng</strong><p class="muted">{{ $order->formattedOrderedAt() }}</p></li>
                @endforelse
            </ol>
        </section>
    </div>
</x-admin-shell>
@endsection
