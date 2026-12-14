@extends('layouts.owner')

@section('title', 'Trang chủ')

@section('content')
    <div class="wrap storefront">

        <section class="hero">
            <div class="hero-copy">
                <h1>Đồ thiết yếu<br>mỗi ngày.</h1>
                <p>Từ bàn chải đến kem đánh răng, tìm những món bạn dùng mỗi ngày ở cùng một nơi.</p>
                <a class="button" href="#san-pham">Xem sản phẩm</a>
            </div>
            <img class="hero-photo" src="{{ asset('images/essentials.jpg') }}" alt="Bàn chải xanh và tuýp kem đánh răng trên kệ đá" width="1536" height="1024" fetchpriority="high">
        </section>

        <section class="collection" id="san-pham">
            <h2>Sản phẩm đang bán</h2>
            <ul class="product-list">
                @forelse ($products as $product)
                    <li><a href="{{ route('products.show', $product) }}"><strong>{{ $product->name }}</strong></a>
                        <span>{{ $product->formattedUnitPrice() }} đ</span></li>
                @empty
                    <li>Hiện chưa có sản phẩm đang bán.</li>
                @endforelse
            </ul>
            @if ($products->previousPageUrl()) <a href="{{ $products->previousPageUrl() }}#san-pham">Trang trước</a> @endif
            @if ($products->nextPageUrl()) <a href="{{ $products->nextPageUrl() }}#san-pham">Trang sau</a> @endif
        </section>
    </div>
@endsection
