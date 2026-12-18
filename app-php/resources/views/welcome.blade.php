@extends('layouts.owner')

@section('title', 'Trang chủ')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('market.css') }}?v={{ filemtime(public_path('market.css')) }}">
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
@endpush
@section('content')
    <div class="wrap storefront market">
        <section class="shopfront">
            <div>
                <h1>Hôm nay bạn<br>cần gì?</h1>
                <form class="search-group" role="search" method="get" action="{{ route('home') }}#san-pham">
                    <label class="sr-only" for="product-search">Tìm theo tên sản phẩm</label>
                    <input id="product-search" name="q" type="search" value="{{ $search }}" placeholder="Tên sản phẩm">
                    <button class="search-submit" type="submit">Tìm</button>
                </form>
                <a class="browse" href="#san-pham">Xem sản phẩm
                    <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M9 2v13m-6-6 6 6 6-6"/>
                    </svg>
                </a>
            </div>
            <img src="{{ asset('images/basket.svg') }}" width="450" height="340" alt="" fetchpriority="high">
        </section>

        <section id="san-pham">
            <div class="catalog-heading">
                <h2>Sản phẩm đang bán</h2>
                @if ($products->isNotEmpty())
                    <p class="muted">Ảnh minh họa theo nhóm sản phẩm</p>
                @endif
            </div>
            @if ($search !== '')
                <p class="catalog-results">
                    <span>{{ $products->isEmpty() ? 'Không tìm thấy sản phẩm phù hợp.' : $products->total().' sản phẩm phù hợp' }}</span>
                    <a href="{{ route('home') }}#san-pham">Xóa bộ lọc</a>
                </p>
            @endif
            @if ($products->isEmpty() && $search === '')
                <p class="muted">Hiện chưa có sản phẩm nào đang bán.</p>
            @elseif ($products->isNotEmpty())
                <ul class="store-grid">
                    @foreach ($products as $product)
                        <li class="store-card">
                            <x-catalog-photo :product="$product" />
                            <span class="store-card-code">Mã {{ $product->stock_code }}</span>
                            <h3 class="store-card-name"><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>
                            <p class="store-card-price">{{ $product->formattedUnitPrice() }}</p>
                        </li>
                    @endforeach
                </ul>

                <x-pagination :paginator="$products->fragment('san-pham')" label="Phân trang sản phẩm" unit="sản phẩm" />
            @endif

        </section>
    </div>
@endsection
