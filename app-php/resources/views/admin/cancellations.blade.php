@extends('layouts.owner')
@section('title', 'Yêu cầu hủy đơn')
@section('content')
<x-admin-shell>
    <div class="admin-header"><h1>Yêu cầu hủy đơn</h1></div>
    @forelse ($requests as $entry)
        <article class="cancel-review">
            <div class="receipt-heading">
                <a href="{{ route('orders.show', $entry->order_code) }}">{{ $entry->order_code }}</a>
                <x-order-state :status="$entry->status" />
            </div>
            <p class="muted">Gửi lúc {{ \Carbon\Carbon::parse($entry->requested_at)->tz('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p>
            <p><strong>Lý do hủy</strong> · {{ $entry->reason }}</p>
            @if ($entry->status === 'pending')
                <form class="confirm-bar" method="post" action="{{ route('admin.cancellations.review', $entry->order_id) }}">
                    @csrf
                    @method('PATCH')
                    <button class="button" name="decision" value="approved">Duyệt hủy</button>
                    <button class="button button-outline" name="decision" value="rejected">Từ chối</button>
                </form>
            @else
                <p class="muted">Đã xử lý lúc {{ \Carbon\Carbon::parse($entry->reviewed_at)->tz('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p>
            @endif
        </article>
    @empty
        <p>Chưa có yêu cầu hủy đơn.</p>
    @endforelse
    <x-pagination :paginator="$requests" label="Phân trang yêu cầu hủy" unit="yêu cầu" />
</x-admin-shell>
@endsection
