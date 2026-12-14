@extends('layouts.owner')
@section('title', 'Đơn hàng '.$order->code)
@section('content')
<section class="wrap storefront">
    <h1>Đơn hàng {{ $order->code }}</h1>
    <p>Thời điểm lập đơn {{ $order->created_at }}</p>
    <ul class="product-list">
        @foreach ($items as $item)
            <li><strong>{{ $item->product_name }}</strong>
                <span>{{ $item->quantity }} × {{ App\Cart::display($item->unit_price) }}</span></li>
        @endforeach
    </ul>
    <h2>Tổng tiền {{ App\Cart::display($order->total) }}</h2>
    <a href="{{ route('home') }}">Về trang chủ</a>
</section>
@endsection
