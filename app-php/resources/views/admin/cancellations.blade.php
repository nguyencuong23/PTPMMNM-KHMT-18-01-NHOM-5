@extends('layouts.owner')
@section('title', 'Yêu cầu hủy đơn')
@section('content')
<x-admin-shell>
    <div class="admin-header"><h1>Yêu cầu hủy đơn</h1></div>
    @forelse ($requests as $entry)
        <article class="cancel-review">
            <div class="receipt-heading">
                <a href="{{ route('admin.sales.show', $entry->order_code) }}">{{ $entry->order_code }}</a>
                <x-order-state :status="$entry->status" />
            </div>
            <p>Đơn hàng · {{ App\Models\Order::STATUS_LABELS[$entry->order_status] ?? 'Đơn lưu trữ' }}</p>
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
    @endforelse
    <x-pagination :paginator="$requests" label="Phân trang yêu cầu hủy" unit="yêu cầu" />
</x-admin-shell>
@endsection
