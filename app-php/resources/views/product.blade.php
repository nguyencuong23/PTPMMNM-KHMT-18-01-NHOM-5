@extends('layouts.owner')
@section('title', $product->name)
@section('meta_description', 'Mua '.$product->name.' (Mã '.$product->stock_code.') giá '.$product->formattedUnitPrice().' tại Tiệm Thiết Yếu.')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
@endpush
@section('content')
<section class="wrap mp-pdp">
    <nav class="mp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('home') }}#san-pham">Sản phẩm</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $product->name }}</span>
    </nav>

    <article class="mp-pdp-card">
        <div class="mp-pdp-gallery">
            <figure>
                <x-catalog-photo loading="eager" :product="$product" />
                <figcaption class="muted">Ảnh minh họa theo nhóm sản phẩm</figcaption>
            </figure>
        </div>

        <div class="mp-pdp-info">
            <div class="mp-pdp-badges">
                <span class="product-state">{{ $product->statusLabel() }}</span>
                <span class="mp-pdp-sku">Mã SP: <strong>{{ $product->stock_code }}</strong></span>
            </div>

            <h1>{{ $product->name }}</h1>

            <div class="mp-price-box">
                <span class="mp-price-label">Đơn giá niêm yết</span>
                <strong class="mp-price-value">{{ $product->formattedUnitPrice() }}</strong>
                <span class="mp-price-note">Giá minh bạch · Đã bao gồm thuế</span>
            </div>

            <dl class="mp-pdp-policies">
                <div>
                    <dt>Vận chuyển</dt>
                    <dd>Giao nhanh nội thành, đóng gói cẩn thận</dd>
                </div>
                <div>
                    <dt>Đổi trả</dt>
                    <dd>Miễn phí đổi trả trong 7 ngày nếu sản phẩm lỗi</dd>
                </div>
                <div>
                    <dt>Cam kết</dt>
                    <dd>100% hàng thiết yếu chọn lọc, kiểm duyệt rõ nguồn gốc</dd>
                </div>
            </dl>

            <div class="mp-pdp-actions">
                @guest
                    <a class="button mp-pdp-cta" href="{{ route('login') }}">Đăng nhập để thêm vào giỏ</a>
                @else
                    <form method="post" action="{{ route('cart.add', $product) }}">
                        @csrf
                        <button class="button mp-pdp-cta" type="submit">
                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h3l3 13h11l3-10H6m8 2v5m-2.5-2.5h5"/>
                                <circle cx="9" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/>
                            </svg>
                            Thêm vào giỏ hàng
                        </button>
                    </form>
                @endguest
                <a class="button button-outline" href="{{ route('home') }}#san-pham">Tiếp tục mua sắm</a>
            </div>
        </div>
    </article>
</section>
@endsection
