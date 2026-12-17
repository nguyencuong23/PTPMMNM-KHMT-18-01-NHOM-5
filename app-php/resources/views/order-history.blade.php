@extends('layouts.owner')
@section('title', 'Đơn mua')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
@endpush
@section('content')
<section class="wrap storefront receipt">
    <div class="receipt-heading">
        <h1>Đơn mua</h1>
        <a href="{{ route('home') }}#san-pham">Tiếp tục mua hàng</a>
    </div>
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
        <p class="collection muted">Bạn chưa có đơn mua nào.</p>
    @endforelse
    <x-pagination :paginator="$orders" label="Phân trang đơn mua" unit="đơn hàng" />
</section>
@endsection
