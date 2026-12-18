@extends('layouts.owner')
@section('title', $product->name)
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
@endpush
@section('content')
<section class="wrap storefront product-detail">
    <a class="product-back" href="{{ route('home') }}#san-pham">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 12H4m7-7-7 7 7 7"/>
        </svg>
        Tất cả sản phẩm
    </a>
    <article class="product-sheet">
        <figure>
            <x-catalog-photo loading="eager" :product="$product" />
            <figcaption class="muted">Ảnh minh họa theo nhóm sản phẩm</figcaption>
        </figure>
        <header>
            <p class="muted">Mã sản phẩm <strong>{{ $product->stock_code }}</strong></p>
            <span class="product-state">{{ $product->statusLabel() }}</span>
        </header>
        <h1>{{ $product->name }}</h1>
        <div class="product-buy">
            <div>
                <p class="muted">Đơn giá</p>
                <strong>{{ $product->formattedUnitPrice() }}</strong>
            </div>
            @guest
                <a class="button" href="{{ route('login') }}">Đăng nhập để thêm vào giỏ</a>
            @else
                <form method="post" action="{{ route('cart.add', $product) }}">
                    @csrf
                    <button class="button" type="submit">
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h3l3 13h11l3-10H6m8 2v5m-2.5-2.5h5"/>
                            <circle cx="9" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/>
                        </svg>
                        Thêm vào giỏ
                    </button>
                </form>
            @endguest
        </div>
    </article>
</section>
@endsection
