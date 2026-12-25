@extends('layouts.owner')
@section('title', 'Yêu cầu hủy đơn')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-table.css') }}?v={{ filemtime(public_path('admin-table.css')) }}">
    <link rel="stylesheet" href="{{ asset('orders.css') }}?v={{ filemtime(public_path('orders.css')) }}">
    <script defer src="{{ asset('admin-table.js') }}?v={{ filemtime(public_path('admin-table.js')) }}"></script>
@endpush

@section('content')
@php
    $hasFilters = collect($filters ?? [])->contains(fn ($value) => filled($value));
    $rangeMax = max(0, (int) ($maxTotalAmount ?? 0));
    $currentMin = filled($filters['total_min'] ?? null)
        ? max(0, min($rangeMax, (int) floor((float) $filters['total_min'])))
        : 0;
    $currentMax = filled($filters['total_max'] ?? null)
        ? max($currentMin, min($rangeMax, (int) ceil((float) $filters['total_max'])))
        : $rangeMax;
@endphp
<x-admin-shell>
    <div class="admin-header"><h1>Yêu cầu hủy đơn</h1></div>
    <form class="order-filters" method="get" action="{{ route('admin.cancellations') }}">
        <div class="field">
            <label for="cancel-code">Mã đơn hàng</label>
            <input name="code" id="cancel-code" value="{{ old('code', $filters['code'] ?? '') }}" maxlength="32" autocapitalize="characters">
            @error('code') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="cancel-recipient">Tên người nhận</label>
            <input name="recipient" id="cancel-recipient" value="{{ old('recipient', $filters['recipient'] ?? '') }}" maxlength="100">
            @error('recipient') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="cancel-status">Trạng thái yêu cầu</label>
            <select class="choice" id="cancel-status" name="status">
                <option value="">Tất cả trạng thái</option>
                <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Chờ duyệt hủy</option>
                <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>Đã duyệt hủy</option>
                <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Đã từ chối</option>
            </select>
            @error('status') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="cancel-order-status">Trạng thái đơn</label>
            <select class="choice" id="cancel-order-status" name="order_status">
                <option value="">Tất cả trạng thái đơn</option>
                @foreach (App\Models\Order::STATUS_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['order_status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('order_status') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="cancel-date-from">Từ ngày</label>
            <input type="date" name="date_from" id="cancel-date-from" value="{{ old('date_from', $filters['date_from'] ?? '') }}">
            @error('date_from') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="cancel-date-to">Đến ngày</label>
            <input type="date" name="date_to" id="cancel-date-to" value="{{ old('date_to', $filters['date_to'] ?? '') }}">
            @error('date_to') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field order-total-range">
            <span class="order-range-label" id="cancel-total-label">Tổng tiền</span>
            <div
                class="adt-range-filter"
                data-standalone-range
                data-range-min="0"
                data-range-max="{{ $rangeMax }}"
                role="group"
                aria-labelledby="cancel-total-label"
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
        <button class="button">Lọc yêu cầu</button>
        @if ($hasFilters)
            <a class="button button-outline" href="{{ route('admin.cancellations') }}">Bỏ lọc</a>
        @endif
    </form>
    @forelse ($requests as $entry)
        <article class="cancel-review">
            <div class="receipt-heading">
                <a href="{{ route('admin.sales.show', $entry->order_code) }}">{{ $entry->order_code }}</a>
                <x-order-state :status="$entry->status" />
            </div>
            <p>Đơn hàng · {{ App\Models\Order::STATUS_LABELS[$entry->order_status] ?? 'Đơn lưu trữ' }}</p>
            <p>Người nhận · {{ $entry->recipient_name ?? 'Chưa ghi nhận' }} · <span class="order-grand-total">{{ App\Cart::display($entry->total_amount) }}</span></p>
            <p class="muted">Gửi lúc {{ \Carbon\Carbon::parse($entry->requested_at)->tz('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p>
            <p><strong>Lý do hủy</strong> · {{ $entry->reason }}</p>
            @if ($entry->status === 'pending')
                <form class="confirm-bar" method="post" action="{{ route('admin.cancellations.review', $entry->order_id) }}">
                    @csrf
                    @method('PATCH')
                    @error('decision') <p class="cancel-error">{{ $message }}</p> @enderror
                    @error('action') <p class="cancel-error">{{ $message }}</p> @enderror
                    <button class="button" name="decision" value="approved">Duyệt hủy</button>
                    <button class="button button-outline" name="decision" value="rejected">Từ chối</button>
                </form>
            @else
                <p class="muted">Đã xử lý lúc {{ \Carbon\Carbon::parse($entry->reviewed_at)->tz('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p>
            @endif
        </article>
    @empty
        @if ($hasFilters)
            <div class="order-panel">
                <p>Không tìm thấy yêu cầu hủy phù hợp.</p>
                <a class="button button-outline" href="{{ route('admin.cancellations') }}">Bỏ lọc</a>
            </div>
        @else
            <div class="adm-clear-queue">
                <svg aria-hidden="true" viewBox="0 0 132 106" width="132" height="106" stroke="var(--color-primary-deep)" fill="none" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round">
                    <ellipse cx="64" cy="56" rx="58" ry="45" fill="var(--color-tint)" stroke="none"/>
                    <g transform="rotate(-8 65 53)">
                        <rect x="35" y="12" width="59" height="81" rx="9" fill="var(--color-tint-strong)"/>
                        <rect x="42" y="20" width="45" height="65" rx="4" fill="var(--color-surface)"/>
                        <rect x="52" y="8" width="26" height="16" rx="5" fill="var(--color-accent-hover)"/>
                        <path d="M50 37h28M50 49h20M50 61h11"/>
                    </g>
                    <circle cx="93" cy="73" r="21" fill="var(--color-primary)"/>
                    <path d="m83 73 7 7 14-15" stroke="var(--color-on-primary)" stroke-width="4"/>
                    <path d="M15 30h10m-5-5v10m87-15h13m-6-6v12" stroke="var(--color-badge)"/>
                </svg>
                <p>Chưa có yêu cầu hủy đơn.</p>
                <a class="button button-outline" href="{{ route('admin') }}">Về tổng quan</a>
            </div>
        @endif
    @endforelse
    <x-pagination :paginator="$requests" label="Phân trang yêu cầu hủy" unit="yêu cầu" />
</x-admin-shell>
@endsection
