@extends('layouts.owner')
@section('title', $product->displayName())
@section('meta_description', 'Mua '.$product->displayName().' (Mã '.$product->stock_code.') giá '.$product->formattedUnitPrice().' tại Tiệm Thiết Yếu.')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
    <link rel="stylesheet" href="{{ asset('market.css') }}?v={{ filemtime(public_path('market.css')) }}">
    <script defer src="{{ asset('product-detail.js') }}?v={{ filemtime(public_path('product-detail.js')) }}"></script>
@endpush
@section('content')
@php
    $stock = $product->stockSummary();
    $gallery = $product->galleryPaths();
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
        {{-- Left: Interactive Multi-Angle Studio Gallery --}}
        <div class="mp-pdp-gallery">
            <figure class="mp-pdp-stage">
                <img
                    src="{{ $gallery[0]['src'] }}"
                    alt="{{ $product->name }}"
                    class="mp-pdp-main-img"
                    data-pdp-main-img
                    fetchpriority="high"
                >
                @if ($stock['level'] === 'low')
                    <span class="mp-card-stock-tag is-low">Sắp hết hàng</span>
                @endif
            </figure>

            <div class="mp-pdp-thumbs" role="group" aria-label="Chọn góc ảnh sản phẩm">
                @foreach ($gallery as $i => $photo)
                    <button
                        type="button"
                        class="mp-pdp-thumb @if($i === 0) is-active @endif"
                        data-pdp-thumb="{{ $photo['src'] }}"
                        aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"
                        aria-label="{{ $photo['label'] }}"
                    >
                        <img src="{{ $photo['src'] }}" alt="" loading="lazy">
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Right: High-Conversion Buy Box --}}
        <div class="mp-pdp-info">
            <div class="mp-pdp-badges">
                <span class="mp-pdp-cat-pill">{{ $product->categoryLabel() }}</span>
                <span class="product-state">{{ $product->statusLabel() }}</span>
                <span class="mp-pdp-sku">Mã SP: <strong data-pdp-sku-code data-base-sku="{{ $product->stock_code }}">{{ $product->stock_code }}</strong></span>
                @if (($soldCount ?? 0) > 0)
                    <span class="mp-pdp-sold">Đã bán <strong>{{ number_format($soldCount, 0, ',', '.') }}</strong></span>
                @endif
            </div>

            <h1>{{ $product->displayName() }}</h1>

            {{-- Price & Live Stock Box --}}
            <div class="mp-price-box">
                <div class="mp-price-top">
                    <span class="mp-price-label">Đơn giá niêm yết</span>
                    <span class="mp-pdp-stock-pill is-{{ $stock['level'] }}">{{ $stock['label'] }}</span>
                </div>
                <strong class="mp-price-value">{{ $product->formattedUnitPrice() }}</strong>
                <div class="mp-stock-meter mp-stock-meter-lg" aria-hidden="true">
                    <span class="mp-stock-fill is-{{ $stock['level'] }}" style="width: {{ $stock['percent'] }}%"></span>
                </div>
                <span class="mp-price-note">Giá minh bạch đã gồm thuế · Sẵn sàng xuất kho giao nhanh</span>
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
                                <input id="pdp-qty" name="quantity" type="number" min="1" max="{{ max(1, min(99, $stock['qty'])) }}" value="1" data-pdp-qty-input>
                                <button type="button" class="mp-qty-btn" data-pdp-qty-plus aria-label="Tăng số lượng">+</button>
                            </div>
                            <span class="mp-qty-avail">{{ $stock['qty'] }} sản phẩm có sẵn</span>
                        </div>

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
        <h2 id="pdp-specs-title">Thông tin chi tiết sản phẩm</h2>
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
                    @php($relStock = $rel->stockSummary())
                    <li class="mp-card">
                        <div class="mp-card-media">
                            <x-catalog-photo :product="$rel" />
                            @if ($relStock['level'] === 'low')
                                <span class="mp-card-stock-tag is-low">Sắp hết</span>
                            @endif
                        </div>
                        <div class="mp-card-body">
                            <div class="mp-card-meta">
                                <span class="mp-card-cat">{{ $rel->categoryLabel() }}</span>
                                <span class="mp-card-sku">{{ $rel->stock_code }}</span>
                            </div>
                            <h3 class="mp-card-title">
                                <a href="{{ route('products.show', $rel) }}">{{ $rel->displayName() }}</a>
                            </h3>
                            <div class="mp-card-foot">
                                <p class="mp-card-price">{{ $rel->formattedUnitPrice() }}</p>
                                <span class="mp-card-status is-{{ $relStock['level'] }}">{{ $relStock['label'] }}</span>
                            </div>
                            <div class="mp-stock-meter" aria-hidden="true">
                                <span class="mp-stock-fill is-{{ $relStock['level'] }}" style="width: {{ $relStock['percent'] }}%"></span>
                            </div>
                        </div>
                    </li>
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
