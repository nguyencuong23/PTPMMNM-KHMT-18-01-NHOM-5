@extends('layouts.owner')

@section('title', 'Trang chủ')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
@endpush
@section('content')
    <div class="wrap storefront">

        <section class="hero">
            <div class="hero-copy">
                <h1>Đồ thiết yếu<br>mỗi ngày</h1>
                <p>Từ bàn chải đến kem đánh răng, tìm những món bạn dùng mỗi ngày ở cùng một nơi.</p>
                <a class="button" href="#san-pham">Xem sản phẩm</a>
            </div>
            <img class="hero-photo" src="{{ asset('images/essentials.jpg') }}" alt="Bàn chải xanh và tuýp kem đánh răng trên kệ đá" width="1536" height="1024" fetchpriority="high">
        </section>

        <section class="collection" id="san-pham">
            <h2>Sản phẩm đang bán</h2>
            @if ($products->isEmpty())
                <p class="muted">Hiện chưa có sản phẩm nào đang bán.</p>
            @else
                <p class="muted photo-note">Ảnh minh họa theo nhóm sản phẩm</p>
                <ul class="store-grid">
                    @foreach ($products as $product)
                        <li class="store-card">
                            <x-catalog-photo :product="$product" />
                            <span class="store-card-code">{{ $product->stock_code }}</span>
                            <h3 class="store-card-name"><a href="{{ route('products.show', $product) }}">{{ $product->displayName() }}</a></h3>
                            <p class="store-card-price">{{ $product->formattedUnitPrice() }}</p>
                        </li>
                    @endforeach
                </ul>

                <x-pagination :paginator="$products->fragment('san-pham')" label="Phân trang sản phẩm" unit="sản phẩm" />
            @endif

        </section>
    </div>
@endsection
