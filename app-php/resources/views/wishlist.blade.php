@extends('layouts.owner')

@section('title', 'Sản phẩm yêu thích')
@section('meta_description', 'Danh sách sản phẩm yêu thích của bạn tại Tiệm Thiết Yếu — theo dõi tình trạng tồn kho và thêm nhanh vào giỏ hàng.')

@section('content')
<section class="wrap wishlist-page" aria-labelledby="wishlist-heading">
    <div class="wishlist-head">
        <div class="wishlist-title-group">
            <div class="wishlist-title-row">
                <h1 id="wishlist-heading">Sản phẩm yêu thích</h1>
                <span class="mp-count-pill">{{ $items->total() }} sản phẩm</span>
            </div>
            <p>Trạng thái bán và tồn kho được cập nhật trực tiếp theo kho hiện tại.</p>
        </div>
        <a class="wishlist-back-link" href="{{ route('home') }}#san-pham">← Tiếp tục mua sắm</a>
    </div>

    @if ($items->isEmpty())
        <div class="wishlist-empty">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 20.5 4.9 13.8a4.9 4.9 0 0 1 6.9-7l.2.2.2-.2a4.9 4.9 0 0 1 6.9 7Z"/>
            </svg>
            <h2>Chưa có sản phẩm yêu thích nào</h2>
            <p>Bấm biểu tượng trái tim trên sản phẩm bạn quan tâm để lưu lại và dễ dàng quay lại mua sau.</p>
            <a class="button" href="{{ route('home') }}#san-pham">Khám phá sản phẩm</a>
        </div>
    @else
        <ul class="wishlist-grid">
            @foreach ($items as $entry)
                @php
                    $product = $entry->product;
                    $isHidden = ! $product || ! $product->is_active;
                    $variants = $product ? $product->skus->sortByDesc('is_primary') : collect();
                    $activeVariants = $variants->where('is_active', true);
                    $single = $activeVariants->count() === 1 ? $activeVariants->first() : null;
                    $hasSellable = ! $isHidden && $activeVariants->contains(fn ($sku) => $sku->sellable());
                    $stock = $isHidden
                        ? ['level' => 'hidden', 'label' => 'Ngừng bán']
                        : $product->stockSummary();
                    $canQuickAdd = ! $isHidden && $single && $single->sellable();
                    $isUnavailable = $isHidden || ! $hasSellable;
                    $displayName = $product ? $product->displayName() : 'Sản phẩm không còn tồn tại';
                    $photo = $product ? asset($single?->photo_path ?: $product->photoPath()) : asset('images/banners/hero-homecare.jpg');
                @endphp

                <li class="wishlist-card @if ($isUnavailable) is-unavailable @endif">
                    <div class="wishlist-card-media">
                        <img src="{{ $photo }}" alt="{{ $single?->photo_path ? $displayName : 'Ảnh minh họa danh mục' }}" loading="lazy">
                        <span class="wishlist-state-badge is-{{ $stock['level'] }}">{{ $stock['label'] }}</span>
                    </div>

                    <div class="wishlist-card-body">
                        <div class="wishlist-card-meta">
                            <span>{{ $product ? $product->categoryLabel() : 'Sản phẩm đã lưu' }}</span>
                            @if ($product)
                                <span class="wishlist-card-code">{{ $product->stock_code }}</span>
                            @endif
                        </div>

                        <h2 class="wishlist-card-title">
                            @if (! $isHidden)
                                <a href="{{ route('products.show', $product) }}">{{ $displayName }}</a>
                            @else
                                {{ $displayName }}
                            @endif
                        </h2>

                        @if ($product)
                            <p class="wishlist-card-price">{{ $product->catalogPrice() }}</p>
                        @endif

                        @if ($isHidden)
                            <p class="wishlist-card-note">Sản phẩm này hiện đã ngừng bán. Bạn có thể bỏ khỏi danh sách yêu thích.</p>
                        @elseif (! $hasSellable)
                            <p class="wishlist-card-note">Sản phẩm hiện chưa có quy cách nào còn hàng để đặt mua.</p>
                        @endif

                        <div class="wishlist-card-actions">
                            @if ($canQuickAdd)
                                <form class="wishlist-buy-form" method="post" action="{{ route('cart.add', $product) }}">
                                    @csrf
                                    <input type="hidden" name="sku_id" value="{{ $single->id }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <input type="hidden" name="quoted_price" value="{{ $single->unit_price }}">
                                    <button type="submit" class="button wishlist-buy-btn">Thêm vào giỏ</button>
                                </form>
                            @elseif ($hasSellable)
                                <a class="button wishlist-buy-btn" href="{{ route('products.show', $product) }}">Chọn quy cách</a>
                            @else
                                <button type="button" class="button wishlist-buy-btn" disabled>
                                    {{ $isHidden ? 'Đã ngừng bán' : 'Tạm hết hàng' }}
                                </button>
                            @endif

                            <form class="wishlist-remove-form" method="post" action="{{ route('wishlist.destroy', $entry->product_id) }}">
                                @csrf
                                @method('DELETE')
                                @if ($items->currentPage() > 1)
                                    <input type="hidden" name="page" value="{{ $items->currentPage() }}">
                                @endif
                                <button type="submit" class="button button-outline wishlist-remove-btn" aria-label="Bỏ {{ $displayName }} khỏi danh sách yêu thích">
                                    Bỏ yêu thích
                                </button>
                            </form>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        <x-pagination :paginator="$items" />
    @endif
</section>
@endsection
