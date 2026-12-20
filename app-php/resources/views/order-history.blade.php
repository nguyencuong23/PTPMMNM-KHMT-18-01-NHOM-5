@extends('layouts.owner')
@section('title', 'Đơn mua')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
@endpush
@section('content')
@php
    $statusFilter = $statusFilter ?? 'all';
    $tabs = [
        'all' => 'Tất cả',
        'active' => 'Đang xử lý',
        'pending' => 'Chờ duyệt hủy',
        'approved' => 'Đã hủy',
        'rejected' => 'Từ chối hủy',
    ];
@endphp
<section class="wrap storefront receipt">
    <nav class="mp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Đơn mua của tôi</span>
    </nav>

    <div class="receipt-heading">
        <h1>Đơn mua</h1>
        <a class="button button-outline" href="{{ route('home') }}#san-pham">Tiếp tục mua hàng</a>
    </div>

    <nav class="order-status-tabs" aria-label="Lọc đơn mua theo trạng thái">
        @foreach ($tabs as $key => $label)
            <a
                class="order-status-tab @if($statusFilter === $key) is-active @endif"
                href="{{ route('orders.index', $key === 'all' ? [] : ['status' => $key]) }}"
                @if($statusFilter === $key) aria-current="page" @endif
            >
                {{ $label }}
            </a>
        @endforeach
    </nav>

    <x-order-lookup :action="route('orders.index')" />

    @forelse ($orders as $order)
        <article class="receipt-panel purchase">
            <header class="receipt-heading">
                <h2>{{ $order->order_code }}</h2>
                <x-order-state :status="$statuses[$order->id] ?? null" />
                <span class="muted">{{ $order->formattedOrderedAt() }}</span>
            </header>
            <ul>
                @foreach ($order->items as $item)
                    <li class="receipt-row">
                        <x-purchased-product :item="$item" />
                        <span>{{ $item->quantity }} × {{ App\Cart::display($item->unit_price) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="receipt-summary">
                <span>Tổng tiền <strong>{{ App\Cart::display($order->total_amount) }}</strong></span>
                <a class="button button-outline" href="{{ route('orders.show', $order->order_code) }}">Xem chi tiết</a>
            </div>
        </article>
    @empty
        <div class="no-orders">
            <img src="{{ asset('images/basket.svg') }}" width="160" height="120" alt="">
            <p>{{ $statusFilter === 'all' ? 'Bạn chưa có đơn mua nào.' : 'Không có đơn mua nào ở trạng thái này.' }}</p>
            <a class="button" href="{{ $statusFilter === 'all' ? route('home').'#san-pham' : route('orders.index') }}">
                {{ $statusFilter === 'all' ? 'Xem sản phẩm' : 'Xem tất cả đơn' }}
            </a>
        </div>
    @endforelse
    <x-pagination :paginator="$orders" label="Phân trang đơn mua" unit="đơn hàng" />
</section>
@endsection
