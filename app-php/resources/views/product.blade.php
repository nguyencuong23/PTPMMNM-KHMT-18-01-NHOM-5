@extends('layouts.owner')
@section('title', $product->name)
@section('content')
<section class="wrap storefront">
    <a href="{{ route('home') }}#san-pham">← Tất cả sản phẩm</a>
    <p class="muted">{{ $product->stock_code }}</p>
    <h1>{{ $product->name }}</h1>
    <h2>{{ $product->formattedUnitPrice() }} đ</h2>
    <form method="post" action="{{ route('cart.add', $product) }}">
        @csrf
        <button class="button">Thêm vào giỏ</button>
    </form>
</section>
@endsection
