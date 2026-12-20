@extends('layouts.owner')
@section('title', $product->displayName())
@section('meta_description', 'Mua '.$product->displayName().' (Mã '.$product->stock_code.') giá '.$product->formattedUnitPrice().' tại Tiệm Thiết Yếu.')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
    <link rel="stylesheet" href="{{ asset('market.css') }}?v={{ filemtime(public_path('market.css')) }}">
    <script defer src="{{ asset('product-detail.js') }}?v={{ filemtime(public_path('product-detail.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('purchase.css') }}?v={{ filemtime(public_path('purchase.css')) }}">
    <link rel="stylesheet" href="{{ asset('product-detail.css') }}?v={{ filemtime(public_path('product-detail.css')) }}">
@endpush
@section('content')
@php
    $stock = $product->stockSummary();
    $productPhoto = asset($product->photoPath());
    $variants = $product->variants();
    $variantGroup = $variants[0]['group'] ?? 'Phân loại';
    $firstVariant = $variants[0] ?? null;
@endphp
<section class="wrap mp-pdp">
    <nav class="mp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('home') }}#san-pham">{{ $product->categoryLabel() }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $product->displayName() }}</span>
    </nav>

    <article class="mp-pdp-card">
        <div class="mp-pdp-gallery">
            <figure class="mp-pdp-stage">
                <img src="{{ $productPhoto }}" alt="{{ $product->displayName() }}" class="mp-pdp-main-img" data-pdp-main-img fetchpriority="high">
                <button type="button" class="detail-zoom" aria-label="Phóng to ảnh sản phẩm" aria-pressed="false" data-zoom>
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="2" aria-hidden="true">
                        <circle cx="10" cy="10" r="7"/><path d="m15 15 6 6M7 10h6"/><path class="zoom-plus" d="M10 7v6"/>
                    </svg>
                </button>
            </figure>
        </div>

        <div class="mp-pdp-info">
            <div class="mp-pdp-badges">


                <span class="mp-pdp-sku">Mã SP: <strong data-pdp-sku-code data-base-sku="{{ $product->stock_code }}">{{ $product->stock_code }}</strong></span>
                @if (($soldCount ?? 0) > 0)
                    <span class="mp-pdp-sold">Đã bán <strong>{{ number_format($soldCount, 0, ',', '.') }}</strong></span>
                @endif
            </div>

            <h1>{{ $product->displayName() }}</h1>

            {{-- Price & Live Stock Box --}}
            <div class="mp-price-box">
                <div class="mp-price-top">
                    <span class="sr-only">Đơn giá</span>
                    <span class="mp-pdp-stock-pill is-{{ $stock['level'] }}">{{ $stock['label'] }}</span>
                </div>
                <strong class="mp-price-value">{{ $product->formattedUnitPrice() }}</strong>
            </div>

            {{-- Interactive Product Variants --}}
            <div class="mp-variant-block">
                <div class="mp-variant-head">
                    <span class="mp-variant-title">{{ $variantGroup }}:</span>
                    <strong data-variant-selected>{{ $firstVariant['label'] ?? 'Tiêu chuẩn' }}</strong>
                </div>
                <div class="mp-variant-list" role="group" aria-label="Chọn {{ mb_strtolower($variantGroup) }}">
                    @foreach ($variants as $i => $variant)
                        <button
                            type="button"
                            class="mp-variant-pill @if($i === 0) is-active @endif"
                            data-variant-btn
                            data-variant-code="{{ $variant['code'] }}"
                            data-variant-label="{{ $variant['label'] }}"
                            aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"
                        >
                            <span>{{ $variant['label'] }}</span>
                            @if ($variant['badge'])
                                <em class="mp-variant-badge">{{ $variant['badge'] }}</em>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Quantity + Add to Cart Form --}}
            <div class="mp-pdp-buy-row">
                @guest
                    <div class="mp-pdp-actions">
                        <a class="button mp-pdp-cta" href="{{ route('login') }}">Đăng nhập để thêm vào giỏ</a>
                        <a class="button button-outline" href="{{ route('home') }}#san-pham">Tiếp tục mua sắm</a>
                    </div>
                @else
                    <form id="pdp-add-form" class="mp-pdp-form" method="post" action="{{ route('cart.add', $product) }}">
                        @csrf
                        <input type="hidden" name="variant" value="{{ $firstVariant['code'] ?? 'STD' }}" data-variant-input>

                        <div class="mp-qty-row">
                            <label for="pdp-qty" class="mp-qty-label">Số lượng</label>
                            <div class="mp-qty-stepper">
                                <button type="button" class="mp-qty-btn" data-pdp-qty-minus aria-label="Giảm số lượng">−</button>
                                <input id="pdp-qty" inputmode="numeric" @error('quantity') aria-invalid="true" aria-describedby="quantity-error" @enderror name="quantity" type="number" min="1" max="{{ max(1, min(99, $stock['qty'])) }}" value="1" data-pdp-qty-input>
                                <button type="button" class="mp-qty-btn" data-pdp-qty-plus aria-label="Tăng số lượng">+</button>
                            </div>

                        </div>

                        @error('quantity')
                            <p id="quantity-error" class="mp-quantity-error" role="alert">{{ $message }}</p>
                        @enderror

                        <div class="mp-pdp-actions">
                            <button class="button mp-pdp-cta" type="submit">
                                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2 3h3l3 13h11l3-10H6m8 2v5m-2.5-2.5h5"/>
                                    <circle cx="9" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/>
                                </svg>
                                Thêm vào giỏ hàng
                            </button>
                            <a class="button button-outline" href="{{ route('cart') }}">Xem giỏ hàng</a>
                        </div>
                    </form>
                @endguest
            </div>

            {{-- Compact Commitment Strip --}}
            <ul class="mp-pdp-trust">
                <li>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    <span>Giao nhanh nội thành</span>
                </li>
                <li>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                    <span>Đổi trả miễn phí 7 ngày</span>
                </li>
                <li>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>Kiểm tra hàng khi nhận</span>
                </li>
            </ul>
        </div>
    </article>

    {{-- Detailed Specifications Card --}}
    <section class="mp-pdp-specs" aria-labelledby="pdp-specs-title">
        <h2 id="pdp-specs-title">Thông tin sản phẩm</h2>
        <dl class="mp-specs-grid">
            <div>
                <dt>Danh mục</dt>
                <dd>{{ $product->categoryLabel() }}</dd>
            </div>
            <div>
                <dt>Mã sản phẩm (SKU)</dt>
                <dd class="mp-mono">{{ $product->stock_code }}</dd>
            </div>
            <div>
                <dt>Tình trạng kho</dt>
                <dd>{{ $stock['label'] }} (Sẵn sàng đóng gói)</dd>
            </div>
            <div>
                <dt>Quy cách / Biến thể</dt>
                <dd>{{ collect($variants)->pluck('label')->implode(' · ') }}</dd>
            </div>
            <div>
                <dt>Vận chuyển</dt>
                <dd>Giao nhanh nội thành, đóng gói chống sốc cẩn thận</dd>
            </div>
            <div>
                <dt>Chính sách đổi trả</dt>
                <dd>Miễn phí đổi trả trong 7 ngày nếu lỗi nhà sản xuất hoặc vận chuyển</dd>
            </div>
        </dl>
    </section>

    {{-- Related Products Section --}}
    @if (isset($relatedProducts) && $relatedProducts->isNotEmpty())
        <section class="mp-pdp-related" aria-labelledby="pdp-related-title">
            <div class="mp-section-bar">
                <div class="mp-section-title">
                    <h2 id="pdp-related-title">Sản phẩm liên quan</h2>
                    <span class="mp-count-pill">{{ $relatedProducts->count() }} gợi ý</span>
                </div>
                <a class="mp-related-all" href="{{ route('home') }}#san-pham">Xem tất cả →</a>
            </div>

            <ul class="mp-product-grid">
                @foreach ($relatedProducts as $rel)
                    <x-market-card :product="$rel" />
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Mobile Sticky Bottom Buy Bar --}}
    <div class="mp-pdp-mobile-bar" role="region" aria-label="Mua nhanh">
        <div class="mp-pdp-mobile-price">
            <span class="mp-pdp-mobile-stock is-{{ $stock['level'] }}">{{ $stock['label'] }}</span>
            <strong>{{ $product->formattedUnitPrice() }}</strong>
        </div>
        @guest
            <a class="button mp-pdp-mobile-btn" href="{{ route('login') }}">Đăng nhập để mua</a>
        @else
            <button class="button mp-pdp-mobile-btn" type="submit" form="pdp-add-form">Thêm vào giỏ</button>
        @endguest
    </div>
</section>
@endsection
