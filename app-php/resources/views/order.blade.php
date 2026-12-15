@extends('layouts.owner')
@section('title', 'Đơn hàng '.$order->order_code)
@section('content')
<section class="wrap storefront receipt">
    <header class="receipt-heading">
        <h1>Chi tiết đơn hàng</h1>
        <span class="receipt-status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
            </svg>
            Đã xác nhận
        </span>
    </header>
    <dl class="receipt-meta">
        <div>
            <dt>Mã đơn hàng</dt>
            <dd>{{ $order->order_code }}</dd>
        </div>
        <div>
            <dt>Thời gian đặt hàng</dt>
            <dd>{{ \Illuminate\Support\Carbon::parse($order->ordered_at)->format('H:i · d/m/Y') }}</dd>
        </div>
    </dl>
    <div class="receipt-panel">
        <div class="receipt-row receipt-labels">
            <h2>Sản phẩm</h2>
            <span>Số lượng × Đơn giá</span>
            <span>Thành tiền</span>
        </div>
        <ul>
            @foreach ($items as $item)
                <li class="receipt-row">
                    <strong>{{ $item->product_name }}</strong>
                    <span>{{ $item->quantity }} × {{ App\Cart::display($item->unit_price) }}</span>
                    <strong>{{ App\Cart::display(App\Cart::decimal((int) round($item->unit_price * 100) * $item->quantity)) }}</strong>
                </li>
            @endforeach
        </ul>
        <div class="receipt-summary">
            <span>{{ $items->sum('quantity') }} sản phẩm</span>
            <h2>Tổng tiền <strong>{{ App\Cart::display($order->total_amount) }}</strong></h2>
        </div>
        <footer class="receipt-actions">
            @auth
                <a href="{{ route('orders.index') }}">Đơn mua của tôi</a>
            @endauth
            <a class="button" href="{{ route('home') }}#san-pham">Tiếp tục mua hàng</a>
        </footer>
    </div>
</section>
@endsection
