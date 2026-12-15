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
            @if ($products->isEmpty())
                <p class="muted">Hiện chưa có sản phẩm nào đang bán.</p>
            @else
                <ul class="store-grid">
                    @foreach ($products as $product)
                        <li class="store-card">
                            <span class="store-card-code">{{ $product->stock_code }}</span>
                            <h3 class="store-card-name"><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>
                            <p class="store-card-price">{{ $product->formattedUnitPrice() }}</p>
                        </li>
                    @endforeach
                </ul>

                @if ($products->hasPages())
                    <nav class="store-pagination" aria-label="Phân trang sản phẩm">
                        <p class="muted pagination-summary">
                            Hiển thị {{ $products->firstItem() }}–{{ $products->lastItem() }} / {{ $products->total() }} sản phẩm
                        </p>
                        <div class="pagination-controls">
                            @if ($products->onFirstPage())
                                <span class="button button-outline button-sm button-disabled" aria-disabled="true">Trang trước</span>
                            @else
                                <a class="button button-outline button-sm" href="{{ $products->previousPageUrl() }}#san-pham" rel="prev">Trang trước</a>
                            @endif

                            <span class="pagination-page">Trang {{ $products->currentPage() }} / {{ $products->lastPage() }}</span>

                            @if ($products->hasMorePages())
                                <a class="button button-outline button-sm" href="{{ $products->nextPageUrl() }}#san-pham" rel="next">Trang sau</a>
                            @else
                                <span class="button button-outline button-sm button-disabled" aria-disabled="true">Trang sau</span>
                            @endif
                        </div>
                    </nav>
                @endif
            @endif

        </section>
    </div>
@endsection
