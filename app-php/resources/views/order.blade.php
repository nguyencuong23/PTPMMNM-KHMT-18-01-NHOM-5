@extends('layouts.owner')

@section('title', 'Đơn hàng '.$order->order_code)

@push('scripts')
    <link rel="stylesheet" href="{{ asset('purchase.css') }}?v={{ filemtime(public_path('purchase.css')) }}">
    <link rel="stylesheet" href="{{ asset('orders.css') }}?v={{ filemtime(public_path('orders.css')) }}">
@endpush

@section('content')
<section class="wrap receipt order-workflow">
    <nav class="mp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('orders.index') }}">Đơn mua</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $order->order_code }}</span>
    </nav>
    @if(session('status') === 'Đã đặt hàng thành công.')
        <p class="order-confirmed"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path pathLength="1" d="m4 12 5 5L20 6"/></svg>Đã đặt hàng thành công</p>
    @endif
    <header class="receipt-heading buy-banner">
        <div>
            <h1 class="receipt-id">Đơn <span>{{ $order->order_code }}</span></h1>
            <p>Đặt lúc {{ $order->formattedOrderedAt() }}</p>
        </div>
    </header>

    @include('order-details')

    @if ($canCancel && ! $cancellation)
        <details class="cancel-section order-panel" @if($errors->has('reason')) open @endif>
            <summary>Yêu cầu hủy đơn hàng</summary>
            <form method="post" action="{{ route('orders.cancel', $order->order_code) }}">
                @csrf
                <label for="reason">Lý do hủy đơn (bắt buộc)</label>
                <textarea id="reason" name="reason" rows="3" maxlength="500" required aria-describedby="cancel-hint{{ $errors->has('reason') ? ' cancel-error' : '' }}" @if($errors->has('reason')) aria-invalid="true" @endif>{{ old('reason') }}</textarea>
                @error('reason') <p id="cancel-error" class="cancel-error">{{ $message }}</p> @enderror
                <p id="cancel-hint" class="muted">Đơn hàng được hủy khi cửa hàng duyệt yêu cầu.</p>
                <button class="button">Gửi yêu cầu hủy</button>
            </form>
        </details>
    @endif

    <footer class="receipt-actions order-actions">
        @if ($order->user_id === auth()->id())
            <form method="post" action="{{ route('orders.reorder', $order->order_code) }}">
                @csrf
                <button type="submit" class="button">Mua lại đơn này</button>
            </form>
        @endif
        @if (auth()->user()->is_owner)
            <a class="button button-outline" href="{{ route('admin.sales.show', $order->order_code) }}">Quản lý đơn hàng</a>
        @endif
        <a class="button button-outline" href="{{ route('orders.index') }}">Đơn hàng của tôi</a>
        <a class="button button-outline" href="{{ route('home') }}#san-pham">Tiếp tục mua hàng</a>
    </footer>
</section>
@endsection
