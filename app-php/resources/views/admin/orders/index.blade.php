@extends('layouts.owner')

@section('title', 'Đơn hàng')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-table.css') }}?v={{ filemtime(public_path('admin-table.css')) }}">
    <link rel="stylesheet" href="{{ asset('orders.css') }}?v={{ filemtime(public_path('orders.css')) }}">
    <script defer src="{{ asset('admin-table.js') }}?v={{ filemtime(public_path('admin-table.js')) }}"></script>
@endpush

@section('content')
<x-admin-shell>
    <div class="admin-header">
        <h1>Đơn hàng</h1>
    </div>
    <form class="order-filters" method="get" action="{{ route('admin.sales.index') }}">
        <div class="field">
            <label for="sales-code">Mã đơn hàng</label>
            <input name="code" id="sales-code" value="{{ $filters['code'] ?? '' }}" maxlength="32" autocapitalize="characters">
            @error('code') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="sales-recipient">Tên người nhận</label>
            <input name="recipient" id="sales-recipient" value="{{ old('recipient', $filters['recipient'] ?? '') }}" maxlength="100">
            @error('recipient') <p class="error">{{ $message }}</p> @enderror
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
        <div class="field">
            <label for="sales-payment-status">Trạng thái thanh toán</label>
            <select class="choice" id="sales-payment-status" name="payment_status">
                <option value="">Tất cả thanh toán</option>
                @foreach (App\Models\Order::PAYMENT_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['payment_status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('payment_status') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="sales-date-from">Từ ngày</label>
            <input type="date" name="date_from" id="sales-date-from" value="{{ old('date_from', $filters['date_from'] ?? '') }}">
            @error('date_from') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="sales-date-to">Đến ngày</label>
            <input type="date" name="date_to" id="sales-date-to" value="{{ old('date_to', $filters['date_to'] ?? '') }}">
            @error('date_to') <p class="error">{{ $message }}</p> @enderror
        </div>
        @php
            $rangeMax = max(0, (int) ($maxTotalAmount ?? 0));
            $currentMin = filled($filters['total_min'] ?? null)
                ? max(0, min($rangeMax, (int) floor((float) $filters['total_min'])))
                : 0;
            $currentMax = filled($filters['total_max'] ?? null)
                ? max($currentMin, min($rangeMax, (int) ceil((float) $filters['total_max'])))
                : $rangeMax;
        @endphp
        <div class="field order-total-range">
            <span class="order-range-label" id="sales-total-label">Tổng tiền</span>
            <div
                class="adt-range-filter"
                data-standalone-range
                data-range-min="0"
                data-range-max="{{ $rangeMax }}"
                role="group"
                aria-labelledby="sales-total-label"
            >
                <div class="adt-range-readout">
                    <span data-range-min-label>{{ number_format($currentMin, 0, ',', '.') }} đ</span>
                    <span class="adt-range-sep">–</span>
                    <span data-range-max-label>{{ number_format($currentMax, 0, ',', '.') }} đ</span>
                </div>
                <div class="adt-range-track">
                    <div class="adt-range-fill" data-range-fill></div>
                    <input
                        type="range"
                        class="adt-range-input"
                        data-range-bound="min"
                        min="0"
                        max="{{ $rangeMax }}"
                        step="1"
                        value="{{ $currentMin }}"
                        aria-label="Tổng tiền tối thiểu"
                        @disabled($rangeMax <= 0)
                    >
                    <input
                        type="range"
                        class="adt-range-input"
                        data-range-bound="max"
                        min="0"
                        max="{{ $rangeMax }}"
                        step="1"
                        value="{{ $currentMax }}"
                        aria-label="Tổng tiền tối đa"
                        @disabled($rangeMax <= 0)
                    >
                </div>
                <input type="hidden" name="total_min" data-range-hidden="min" value="{{ $currentMin > 0 ? $currentMin : '' }}">
                <input type="hidden" name="total_max" data-range-hidden="max" value="{{ $currentMax < $rangeMax ? $currentMax : '' }}">
            </div>
            @error('total_min') <p class="error">{{ $message }}</p> @enderror
            @error('total_max') <p class="error">{{ $message }}</p> @enderror
        </div>
        <button class="button">Tìm đơn hàng</button>
        @if (collect($filters)->contains(fn ($value) => filled($value)))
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
