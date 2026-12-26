@extends('layouts.owner')
@section('title', 'Đơn mua')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
    <link rel="stylesheet" href="{{ asset('purchase.css') }}?v={{ filemtime(public_path('purchase.css')) }}">
@endpush
@section('content')
@php
    $statusFilter = $statusFilter ?? 'all';
    $tabs = [
        'all' => 'Tất cả',
        'active' => 'Đang xử lý',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn tất',
        'pending' => 'Chờ duyệt hủy',
        'approved' => 'Đã hủy',
        'rejected' => 'Từ chối hủy',
    ];
@endphp
<section class="wrap storefront receipt">
    <nav class="mp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Đơn hàng của tôi</span>
    </nav>

    <div class="receipt-heading buy-banner"> <svg class="buy-engraving" aria-hidden="true" viewBox="0 0 120 80" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m21 39 78-4-10 33-53 4zM16 38l85-5 1 7-85 6zM35 36l14-24m29 22L63 12M43 51l4 13m10-15 2 14m13-16-1 15m14-16-4 14"/><path d="M55 32c-9-5-12-14-11-24 11 3 17 12 16 23m2-1c-1-11 5-18 15-22 0 11-4 18-15 22Z" fill="currentColor" stroke="none"/></svg>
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
                <span class="receipt-status">{{ $order->statusLabel($statuses[$order->id] ?? null) }}</span>
                @if (in_array($statuses[$order->id] ?? null, ['pending', 'rejected'], true))
                    <x-order-state :status="$statuses[$order->id]" />
                @endif
                <span class="muted">{{ $order->formattedOrderedAt() }}</span>
            </header>
            <ul>
                @foreach ($order->items as $item)
                    <li class="receipt-row">
                        <div>
                            <x-purchased-product :item="$item" />
                            <small class="muted">SKU {{ $item->stock_code }} @if($item->variant_label) · {{ $item->variant_label }} @endif</small>
                        </div>
                        <span>{{ $item->quantity }} × {{ App\Cart::display($item->unit_price) }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="receipt-payment">{{ $order->shippingLabel() }} · {{ $order->paymentLabel() }}</p>
            <div class="receipt-summary">
                <span>Tổng tiền <strong>{{ App\Cart::display($order->total_amount) }}</strong></span>
                <div class="receipt-summary-actions">
                    <form method="post" action="{{ route('orders.reorder', $order->order_code) }}">
                        @csrf
                        <button type="submit" class="button">Mua lại</button>
                    </form>
                    <a class="button button-outline" href="{{ route('orders.show', $order->order_code) }}">Xem chi tiết</a>
                </div>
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
