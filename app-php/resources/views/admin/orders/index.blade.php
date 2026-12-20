@extends('layouts.owner')

@section('title', 'Đơn hàng trực tuyến')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('orders.css') }}?v={{ filemtime(public_path('orders.css')) }}">
@endpush

@section('content')
<x-admin-shell>
    <div class="admin-header">
        <h1>Đơn hàng trực tuyến</h1>
        <a class="button button-outline" href="{{ route('admin.cancellations') }}">Yêu cầu hủy</a>
    </div>
    <form class="order-filters" method="get" action="{{ route('admin.sales.index') }}">
        <div class="field">
            <label for="sales-code">Mã đơn hàng</label>
            <input name="code" id="sales-code" value="{{ $filters['code'] ?? '' }}" maxlength="32" autocapitalize="characters">
            @error('code') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="sales-status">Trạng thái đơn</label>
            <select class="choice" id="sales-status" name="status">
                <option value="">Tất cả trạng thái</option>
                @foreach (App\Models\Order::STATUS_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('status') <p class="error">{{ $message }}</p> @enderror
        </div>
        <button class="button">Tìm đơn hàng</button>
        @if (filled($filters['code'] ?? null) || filled($filters['status'] ?? null))
            <a class="button button-outline" href="{{ route('admin.sales.index') }}">Bỏ lọc</a>
        @endif
    </form>

    <div class="order-workflow" aria-label="Kết quả tìm đơn hàng">
        @forelse ($orders as $order)
            <article class="order-panel sales-entry">
                <div>
                    <h2><a href="{{ route('admin.sales.show', $order->order_code) }}">{{ $order->order_code }}</a></h2>
                    <p class="muted">{{ $order->formattedOrderedAt() }}</p>
                </div>
                <dl class="order-details-grid">
                    <div><dt>Người nhận</dt><dd>{{ $order->recipient_name ?? 'Chưa ghi nhận' }}</dd></div>
                    <div>
                        <dt>Đơn hàng</dt>
                        <dd>{{ $order->statusLabel($order->cancellation_status) }}</dd>
                        @if ($order->cancellation_status === 'pending')
                            <dd><x-order-state status="pending" /></dd>
                        @endif
                    </div>
                    <div><dt>Thanh toán</dt><dd>{{ $order->paymentLabel() }}</dd></div>
                    <div><dt>Tổng tiền</dt><dd class="order-grand-total">{{ App\Cart::display($order->total_amount) }}</dd></div>
                </dl>
            </article>
        @empty
            <div class="order-panel"><p>Không tìm thấy đơn hàng phù hợp.</p></div>
        @endforelse
    </div>
    <x-pagination :paginator="$orders" label="Phân trang đơn hàng" unit="đơn hàng" />
</x-admin-shell>
@endsection
