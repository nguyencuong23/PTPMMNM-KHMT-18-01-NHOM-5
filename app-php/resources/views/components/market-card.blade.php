@props(['product', 'quickAdd' => false])
@php
    $stock = $product->stockSummary();
    $single = $product->skus->count() === 1 ? $product->skus->first() : null;
    $canAdd = $quickAdd && auth()->check() && $product->is_active && $single?->sellable();
    $name = $product->name;
    $reviewCount = (int) ($product->reviews_count ?? 0);
    $reviewAvg = $reviewCount > 0 ? round((float) ($product->reviews_avg_rating ?? 0), 1) : null;
    $isWished = auth()->check() && auth()->user()->hasWishlisted($product->id);
    $isCompared = in_array($product->id, \App\Http\Controllers\CompareController::ids(request()), true);
@endphp
<li class="mp-card" data-product="{{ $product->id }}">
    <div class="mp-card-media">
        <span class="catalog-photo">
            <img src="{{ asset($single?->photo_path ?: $product->photoPath()) }}" alt="{{ $single?->photo_path ? $name : 'Ảnh minh họa danh mục' }}" loading="lazy" style="width:100%;height:100%;object-fit:cover;position:static">
        </span>
        <span class="mp-card-status is-{{ $stock['level'] }}">
            <svg width="16" height="16" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                @if ($stock['level'] === 'low')
                    <path d="M4 2h12M4 18h12M5 2q0 6 5 8-5 2-5 8m10-16q0 6-5 8 5 2 5 8"/>
                    <path d="M8 6h4l-2 2Zm-1 10 3-3 3 3Z" fill="currentColor"/>
                @elseif ($stock['level'] === 'out')
                    <circle cx="10" cy="10" r="8"/><path d="M6 10h8"/>
                @else
                    <path d="m2 6 8-4 8 4v8l-8 4-8-4zm0 0 8 4 8-4m-8 4v8M6 4l8 4v3"/>
                @endif
            </svg>
            {{ $stock['label'] }}
        </span>
        @auth
            <form class="mp-wish-form" method="post" action="{{ route('wishlist.toggle', $product) }}" data-wishlist-form="{{ $product->id }}">
                @csrf
                <button
                    type="submit"
                    class="mp-wish-btn @if($isWished) is-saved @endif"
                    data-wishlist-btn
                    data-product-name="{{ $name }}"
                    aria-pressed="{{ $isWished ? 'true' : 'false' }}"
                    aria-label="{{ $isWished ? 'Bỏ yêu thích ' : 'Lưu yêu thích ' }}{{ $name }}"
                    title="{{ $isWished ? 'Bỏ khỏi danh sách yêu thích' : 'Lưu vào danh sách yêu thích' }}"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20.5 4.9 13.8a4.9 4.9 0 0 1 6.9-7l.2.2.2-.2a4.9 4.9 0 0 1 6.9 7Z"/>
                    </svg>
                </button>
            </form>
        @else
            <div class="mp-wish-link-wrap">
                <a class="mp-wish-btn" href="{{ route('login') }}" aria-label="Đăng nhập để lưu yêu thích {{ $name }}" title="Đăng nhập để lưu yêu thích">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20.5 4.9 13.8a4.9 4.9 0 0 1 6.9-7l.2.2.2-.2a4.9 4.9 0 0 1 6.9 7Z"/>
                    </svg>
                </a>
            </div>
        @endauth
        @if ($canAdd)
            <form class="mp-quick-add-form" method="post" action="{{ route('cart.add', $product) }}">
                @csrf
                <input type="hidden" name="sku_id" value="{{ $single->id }}">
                <input type="hidden" name="quantity" value="1">
                <input type="hidden" name="quoted_price" value="{{ $single->unit_price }}">
                <button type="submit" class="mp-quick-add-btn" title="Thêm nhanh vào giỏ" aria-label="Thêm {{ $name }} vào giỏ hàng">
                    <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 4h3l3 12h11l3-9h-4M9 7h6m-3-3v6"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/>
                    </svg>
                </button>
            </form>
        @else
            <span class="mp-card-preview" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 4h3l3 12h11l3-9h-4M9 7h6m-3-3v6"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/>
                </svg>
            </span>
        @endif
    </div>
    <div class="mp-card-body">
        <span class="mp-card-cat">{{ $product->categoryLabel() }}</span>
        <h3 class="mp-card-title">
            <a href="{{ route('products.show', $product) }}" title="Xem chi tiết {{ $name }}">{{ $name }}</a>
        </h3>
        @if ($reviewCount > 0 && $reviewAvg !== null)
            <p class="mp-card-rating" aria-label="Đánh giá {{ number_format($reviewAvg, 1, ',', '.') }} trên 5 sao từ {{ $reviewCount }} lượt">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="m12 2.4 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.2l-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9Z"/>
                </svg>
                <strong>{{ number_format($reviewAvg, 1, ',', '.') }}</strong>
                <span>({{ $reviewCount }})</span>
            </p>
        @endif
        <div class="mp-card-foot">
            <p class="mp-card-price">{{ $product->catalogPrice() }}</p>
            <span class="mp-card-sku">@if ($single)<span>Mã</span>{{ $single->code }}@else Chọn quy cách @endif</span>
        </div>
        <form class="mp-compare-form" method="post" action="{{ route('compare.toggle', $product->id) }}">
            @csrf
            <button type="submit" class="mp-compare-btn @if($isCompared) is-compared @endif" aria-pressed="{{ $isCompared ? 'true' : 'false' }}">
                {{ $isCompared ? 'Đang so sánh' : 'So sánh' }}
            </button>
        </form>
    </div>
</li>
