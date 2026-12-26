@extends('layouts.owner')

@section('title', 'So sánh sản phẩm')

@section('content')
<section class="wrap compare-page" aria-labelledby="compare-heading">
    <nav class="mp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">So sánh sản phẩm</span>
    </nav>

    <header class="compare-head">
        <div class="compare-head-title">
            <h1 id="compare-heading">So sánh sản phẩm</h1>
            <span class="mp-count-pill">{{ $products->count() }}/{{ $maxItems }} sản phẩm</span>
        </div>

        <div class="compare-head-actions">
            <a class="button button-outline" href="{{ route('home') }}#san-pham">Thêm sản phẩm khác</a>
            @if ($products->isNotEmpty())
                <form method="post" action="{{ route('compare.clear') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="compare-remove-btn">Xóa tất cả</button>
                </form>
            @endif
        </div>
    </header>

    @if ($products->isEmpty())
        <div class="compare-empty">
            <h2>Chưa có sản phẩm nào trong bảng so sánh</h2>
            <p>Hãy bấm nút <strong>So sánh</strong> trên tối đa {{ $maxItems }} sản phẩm ở Trang chủ hoặc trang Chi tiết để đối chiếu giá bán, tồn kho và đánh giá.</p>
            <a class="button" href="{{ route('home') }}#san-pham">Khám phá sản phẩm</a>
        </div>
    @else
        <div class="compare-table-wrap" role="region" aria-label="Bảng so sánh sản phẩm" tabindex="0">
            <table class="compare-table">
                <tbody>
                    <tr>
                        <th scope="row">Sản phẩm</th>
                        @foreach ($products as $product)
                            @php
                                $single = $product->skus->count() === 1 ? $product->skus->first() : null;
                                $photo = asset($single?->photo_path ?: $product->photoPath());
                            @endphp
                            <td>
                                <div class="compare-product-head">
                                    <a class="compare-thumb" href="{{ route('products.show', $product) }}">
                                        <img src="{{ $photo }}" alt="{{ $product->name }}" loading="lazy">
                                    </a>
                                    <a class="compare-name" href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
                                </div>
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Giá bán</th>
                        @foreach ($products as $product)
                            <td class="compare-price">{{ $product->catalogPrice() }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Mã hàng</th>
                        @foreach ($products as $product)
                            <td class="compare-code">{{ $product->stock_code }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Danh mục</th>
                        @foreach ($products as $product)
                            <td>{{ $product->categoryLabel() }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Tình trạng kho</th>
                        @foreach ($products as $product)
                            @php
                                $stock = $product->stockSummary();
                            @endphp
                            <td>{{ $stock['label'] }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Quy cách (SKU)</th>
                        @foreach ($products as $product)
                            @php
                                $activeCount = $product->skus->where('is_active', true)->count();
                            @endphp
                            <td>{{ $activeCount > 0 ? $activeCount.' quy cách' : 'Ngừng kinh doanh' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Đánh giá người mua</th>
                        @foreach ($products as $product)
                            @php
                                $count = (int) ($product->reviews_count ?? 0);
                                $avg = $count > 0 ? round((float) ($product->reviews_avg_rating ?? 0), 1) : null;
                            @endphp
                            <td>
                                @if ($count > 0 && $avg !== null)
                                    <span class="compare-rating">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="m12 2.4 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.2l-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9Z"/>
                                        </svg>
                                        {{ number_format($avg, 1, ',', '.') }}/5 ({{ $count }})
                                    </span>
                                @else
                                    <span class="muted">Chưa có đánh giá</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">Thao tác</th>
                        @foreach ($products as $product)
                            <td>
                                <div class="compare-actions-cell">
                                    <a class="button" href="{{ route('products.show', $product) }}">Xem &amp; mua</a>
                                    <form method="post" action="{{ route('compare.destroy', $product->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="compare-remove-btn">Bỏ khỏi so sánh</button>
                                    </form>
                                </div>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
