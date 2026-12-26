@extends('layouts.owner')
@section('title', $product->name)
@section('meta_description', 'Mua '.$product->name.' (Mã '.$product->stock_code.') giá '.$product->catalogPrice().' tại Tiệm Thiết Yếu.')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
    <link rel="stylesheet" href="{{ asset('market.css') }}?v={{ filemtime(public_path('market.css')) }}">
    <script defer src="{{ asset('product-detail.js') }}?v={{ filemtime(public_path('product-detail.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('purchase.css') }}?v={{ filemtime(public_path('purchase.css')) }}">
    <link rel="stylesheet" href="{{ asset('product-detail.css') }}?v={{ filemtime(public_path('product-detail.css')) }}">
    <link rel="stylesheet" href="{{ asset('recently-viewed.css') }}?v={{ filemtime(public_path('recently-viewed.css')) }}">
    <link rel="stylesheet" href="{{ asset('reviews.css') }}?v={{ filemtime(public_path('reviews.css')) }}">
@endpush
@section('content')
@php
    $variants = $product->skus->sortByDesc('is_primary');
    $skuId = old('sku_id',request('sku'));
    $selected = $variants->count() === 1 ? $variants->first() : (is_scalar($skuId) ? $variants->find($skuId) : null);
    $stock = $selected?->stockSummary() ?? ['level'=>'unknown','label'=>$variants->isEmpty() ? 'Ngừng kinh doanh' : 'Chọn quy cách để xem tồn'];
    $price = $selected?->formattedUnitPrice() ?? $product->catalogPrice();
    $productPhoto = asset($selected?->photo_path ?: $product->photoPath());
    $canAdd = $selected?->sellable() ?? false;
    $isWished = auth()->check() && auth()->user()->hasWishlisted($product->id);
    $isCompared = in_array($product->id, \App\Http\Controllers\CompareController::ids(request()), true);
    $describe = fn ($sku) => collect($sku?->attributes_json)->map(fn ($value,$key)=>$key.': '.$value)->implode(' · ');
@endphp
<section class="wrap mp-pdp">
    <nav class="mp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('home') }}#san-pham">{{ $product->categoryLabel() }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $product->name }}</span>
    </nav>

    <article class="mp-pdp-card">
        <div class="mp-pdp-gallery">
            <figure class="mp-pdp-stage" data-detail="{{ $product->id }}" data-original="{{ asset($product->photoPath()) }}">
                <img src="{{ $productPhoto }}" alt="{{ $product->name }}" class="mp-pdp-main-img" data-pdp-main-img fetchpriority="high">
                <button type="button" class="detail-zoom" aria-label="Phóng to ảnh sản phẩm" aria-pressed="false" data-zoom @if(!$selected?->photo_path) hidden @endif>
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="2" aria-hidden="true">
                        <circle cx="10" cy="10" r="7"/><path d="m15 15 6 6M7 10h6"/><path class="zoom-plus" d="M10 7v6"/>
                    </svg>
                </button>
            </figure>
            <p class="muted" data-photo-note @if(!$selected?->photo_path) hidden @endif>{{ $selected?->photo_path ? 'Ảnh của SKU '.$selected->code : '' }}</p>
        </div>
        <div class="mp-pdp-info">
            <h1>{{ $product->name }}</h1>
            <div class="mp-pdp-badges">
                <span class="mp-pdp-sku">Mã SKU <strong data-pdp-sku-code>{{ $selected?->code ?? '—' }}</strong></span>
                @if (isset($reviewSummary))
                    <a href="#danh-gia" class="pdp-rating-link @if ($reviewSummary['count'] === 0) is-empty @endif">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="m12 2.4 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.2l-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9Z"/>
                        </svg>
                        @if ($reviewSummary['count'] > 0)
                            <span>{{ number_format($reviewSummary['average'], 1, ',', '.') }}/5 ({{ $reviewSummary['count'] }} đánh giá)</span>
                        @else
                            <span>Chưa có đánh giá</span>
                        @endif
                    </a>
                @endif
            </div>
            <div class="mp-price-box" aria-live="polite">
                <strong class="mp-price-value" data-price>{{ $price }}</strong>
                <span class="mp-pdp-stock-pill is-{{ $stock['level'] }}" data-stock>{{ $stock['label'] }}</span>
            </div>
            @if ($variants->count() > 1 || ($selected && $describe($selected) !== ''))
                <div class="mp-variant-block" id="quy-cach">
                    <div class="mp-variant-head">
                        <span class="mp-variant-title">{{ $variants->count() > 1 ? 'Chọn quy cách' : 'Quy cách' }}</span>
                        <strong data-variant-selected>{{ $selected ? ($selected->label ?: $selected->code) : '' }}</strong>
                    </div>
                    @if ($variants->count() > 1)
                        <div class="mp-variant-list" role="group" aria-label="Chọn quy cách">
                            @foreach ($variants as $variant)
                                <a href="{{ route('products.show',['id'=>$product->id,'sku'=>$variant->id]) }}#quy-cach"
                                    class="mp-variant-pill {{ $selected?->is($variant) ? 'is-active' : '' }}"
                                    aria-current="{{ $selected?->is($variant) ? 'true' : 'false' }}"
                                    data-variant-btn data-id="{{ $variant->id }}" data-code="{{ $variant->code }}"
                                    data-label="{{ $variant->label ?: $variant->code }}" data-unit="{{ $variant->unit }}"
                                    data-photo="{{ asset($variant->photoPath()) }}" data-own-photo="{{ (int) !!$variant->photo_path }}"
                                    data-price-text="{{ $variant->formattedUnitPrice() }}" data-quote="{{ $variant->unit_price }}"
                                    data-available="{{ $variant->sellable() ? min(999,$variant->stock) : 0 }}"
                                    data-status="{{ $variant->stockSummary()['label'] }}" data-level="{{ $variant->stockSummary()['level'] }}"
                                    data-attributes="{{ $describe($variant) }}">
                                    <span>{{ $variant->label ?: $variant->code }}
                                        <small>{{ $variant->label ? $variant->code.' · ' : '' }}{{ $variant->stockSummary()['label'] }}</small>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                    <p data-attributes-text>{{ $describe($selected) }}</p>
                </div>
            @endif
            @error('sku_id')<p class="mp-quantity-error" role="alert">{{ $message }}</p>@enderror
            @error('quoted_price')<p class="mp-quantity-error" role="alert">{{ $message }}</p>@enderror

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
                        <input type="hidden" name="sku_id" value="{{ $selected?->id }}" data-variant-input>
                        <input type="hidden" name="quoted_price" value="{{ $selected?->unit_price }}">

                        <div class="mp-qty-row">
                            <label for="pdp-qty" class="mp-qty-label">Số lượng</label>
                            <div class="mp-qty-stepper">
                                <button type="button" class="mp-qty-btn" data-pdp-qty-minus disabled aria-label="Giảm số lượng">−</button>
                                <input id="pdp-qty" inputmode="numeric" aria-describedby="quantity-error" required
                                    name="quantity" type="number" min="1" max="{{ $canAdd ? min(999,$selected->stock) : 1 }}"
                                    @disabled(!$canAdd) value="{{ is_scalar(old('quantity')) ? old('quantity') : 1 }}" data-pdp-qty-input>
                                <button type="button" class="mp-qty-btn" data-pdp-qty-plus aria-label="Tăng số lượng" @disabled(!$canAdd)>+</button>
                            </div>
                        </div>
                        <p id="quantity-error" class="mp-quantity-error" role="alert">{{ $errors->first('quantity') }}</p>
                        <div class="mp-pdp-actions mp-pdp-actions-primary">
                            <button class="button mp-pdp-cta" type="submit" name="buy_now" value="1" data-add-sku @disabled(!$canAdd)>
                                Mua ngay
                            </button>
                        </div>
                    </form>
                    <div class="mp-pdp-secondary-actions">
                        <button class="button button-outline mp-pdp-add-btn" type="submit" form="pdp-add-form" data-add-sku @disabled(!$canAdd)>
                            <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h3l3 13h11l3-10H6m8 2v5m-2.5-2.5h5"/>
                                <circle cx="9" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/>
                            </svg>
                            Thêm vào giỏ hàng
                        </button>
                        <form class="pdp-wish-form" method="post" action="{{ route('wishlist.toggle', $product) }}" data-wishlist-form="{{ $product->id }}">
                            @csrf
                            <button
                                type="submit"
                                class="button button-outline pdp-wish-btn @if($isWished) is-saved @endif"
                                data-wishlist-btn
                                data-product-name="{{ $product->name }}"
                                aria-pressed="{{ $isWished ? 'true' : 'false' }}"
                                aria-label="{{ $isWished ? 'Bỏ yêu thích ' : 'Lưu yêu thích ' }}{{ $product->name }}"
                            >
                                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20.5 4.9 13.8a4.9 4.9 0 0 1 6.9-7l.2.2.2-.2a4.9 4.9 0 0 1 6.9 7Z"/>
                                </svg>
                                <span data-wishlist-text>{{ $isWished ? 'Đã thích' : 'Yêu thích' }}</span>
                            </button>
                        </form>
                    </div>
                @endguest
                <form class="pdp-compare-form" method="post" action="{{ route('compare.toggle', $product->id) }}">
                    @csrf
                    <button type="submit" class="button button-outline pdp-compare-btn" aria-pressed="{{ $isCompared ? 'true' : 'false' }}">
                        {{ $isCompared ? 'Đã thêm vào so sánh (Bỏ chọn)' : 'So sánh sản phẩm' }}
                    </button>
                </form>
            </div>

            {{-- Compact Commitment Strip --}}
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
                <dt>Mã sản phẩm</dt>
                <dd class="mp-mono">{{ $product->stock_code }}</dd>
            </div>
            <div>
                <dt>Đơn vị tính</dt>
                <dd data-sku-unit>{{ $selected?->unit ?: '—' }}</dd>
            </div>
        </dl>
    </section>

    {{-- Verified Buyer Reviews Section --}}
    @if (isset($reviewSummary, $reviews))
        <x-product-reviews
            :product="$product"
            :review-summary="$reviewSummary"
            :rating-filter="$ratingFilter ?? null"
            :reviews="$reviews"
            :my-review="$myReview ?? null"
            :can-review="$canReview ?? false"
        />
    @endif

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

    @if (isset($recentlyViewed) && $recentlyViewed->isNotEmpty())
        <x-recently-viewed :products="$recentlyViewed" />
    @endif

    {{-- Mobile Sticky Bottom Buy Bar --}}
    <div class="mp-pdp-mobile-bar" role="region" aria-label="Mua nhanh">
        <div class="mp-pdp-mobile-price">
            <span data-stock class="mp-pdp-mobile-stock is-{{ $stock['level'] }}">{{ $stock['label'] }}</span>
            <strong data-price>{{ $price }}</strong>
        </div>
        @guest
            <a class="button mp-pdp-mobile-btn" href="{{ route('login') }}">Đăng nhập để mua</a>
        @else
            <button class="button mp-pdp-mobile-btn" type="submit" form="pdp-add-form" name="buy_now" value="1" data-add-sku @disabled(!$canAdd)>Mua ngay</button>
        @endguest
    </div>
</section>
@endsection
