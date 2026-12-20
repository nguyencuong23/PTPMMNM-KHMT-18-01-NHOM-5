@extends('layouts.owner')

@section('title', 'Trang chủ')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('market.css') }}?v={{ filemtime(public_path('market.css')) }}">
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
    <script defer src="{{ asset('tableware.js') }}?v={{ filemtime(public_path('tableware.js')) }}"></script>
@endpush

@section('content')
    @php
        $sort = $sort ?? 'newest';
        $priceRange = $priceRange ?? '';
        $isFiltering = $search !== '' || $priceRange !== '' || $sort !== 'newest';
        $quickCategories = [
            ['label' => 'Tất cả', 'q' => '', 'icon' => 'all'],
            ['label' => 'Kem đánh răng', 'q' => 'Kem', 'icon' => 'toothpaste'],
            ['label' => 'Bàn chải', 'q' => 'Bàn chải', 'icon' => 'toothbrush'],
            ['label' => 'Túi đựng', 'q' => 'BAG', 'icon' => 'bag'],
            ['label' => 'Cốc & ly', 'q' => 'MUG', 'icon' => 'mug'],
            ['label' => 'Đèn chiếu sáng', 'q' => 'LIGHT', 'icon' => 'lamp'],
            ['label' => 'Hộp & khay', 'q' => 'BOX', 'icon' => 'storage-box'],
            ['label' => 'Đồng hồ', 'q' => 'CLOCK', 'icon' => 'clock'],
        ];
        $category = $search !== '' ? collect($quickCategories)->first(fn ($cat) => mb_strtolower($search) === mb_strtolower($cat['q'])) : null;
    @endphp

    <div class="wrap mp-home">
        {{-- Quick Category Bar with Domain-Specific Icons --}}
        <section class="mp-cat-panel" aria-label="Danh mục tìm nhanh">
            <div class="mp-cat-list">
                @foreach ($quickCategories as $cat)
                    @php
                        $isActive = mb_strtolower($search) === mb_strtolower($cat['q']);
                        $href = $cat['q'] === '' ? route('home').'#san-pham' : route('home', ['q' => $cat['q']]).'#san-pham';
                    @endphp
                    <a class="mp-cat-item @if($isActive) is-active @endif" href="{{ $href }}" @if($isActive) aria-current="true" @endif>
                        <span class="mp-cat-icon" aria-hidden="true">
                            @include('components.category-art', ['icon' => $cat['icon']])
                        </span>
                        <span>{{ $cat['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        @if (!$isFiltering && $products->onFirstPage() && $products->isNotEmpty())
            <x-tableware />
        @endif

        {{-- Product Catalog Section --}}
        <section id="san-pham" class="mp-catalog">
            <div class="mp-section-bar">
                <div class="mp-section-title">
                    @if ($isFiltering || !$products->onFirstPage() || $products->isEmpty())
                        <h1>
                            @if ($category)
                                @include('components.category-art', ['icon' => $category['icon']])
                            @endif
                            {{ $category['label'] ?? ($search !== '' ? 'Kết quả tìm kiếm' : 'Tất cả sản phẩm') }}
                        </h1>
                    @else
                        <h2>Tất cả sản phẩm</h2>
                    @endif
                    @if ($products->isNotEmpty())
                        <span class="mp-count-pill">{{ number_format($products->total(), 0, ',', '.') }} sản phẩm{{ $search !== '' && !$category ? ' phù hợp' : '' }}</span>
                    @endif
                </div>

                @if ($category)
                    <a class="catalog-reset" href="{{ route('home') }}#san-pham" aria-label="Xóa bộ lọc tìm kiếm">Xóa lọc</a>
                @endif
                <div class="mp-catalog-controls">
                    <form class="mp-catalog-filters" method="get" action="{{ route('home') }}#san-pham">
                        @if ($search !== '')
                            <input type="hidden" name="q" value="{{ $search }}">
                        @endif
                        <label class="sr-only" for="catalog-price-filter">Lọc theo khoảng giá</label>
                        <div class="catalog-choice">
                            <svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" fill="none" aria-hidden="true"><path d="M3 7h6m4 0h8M3 17h11m4 0h3M9 4v6h4V4zM14 14v6h4v-6z"/></svg>
                            <select id="catalog-price-filter" name="price" class="mp-control-select" onchange="this.form.submit()">
                                <option value="" @selected($priceRange === '')>Mọi mức giá</option>
                                <option value="under_50" @selected($priceRange === 'under_50')>Dưới 50.000 đ</option>
                                <option value="50_200" @selected($priceRange === '50_200')>50.000 – 200.000 đ</option>
                                <option value="over_200" @selected($priceRange === 'over_200')>Trên 200.000 đ</option>
                            </select>
                            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 6 5 5 5-5"/></svg>
                        </div>

                        <label class="sr-only" for="catalog-sort">Sắp xếp sản phẩm</label>
                        <div class="catalog-choice">
                            <svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" fill="none" aria-hidden="true"><path d="M4 5h11M4 10h8M4 15h5M18 6v14m-4-4 4 4 4-4"/></svg>
                            <select id="catalog-sort" name="sort" class="mp-control-select" onchange="this.form.submit()">
                                <option value="newest" @selected($sort === 'newest')>Mới nhất</option>
                                <option value="price_asc" @selected($sort === 'price_asc')>Giá thấp → cao</option>
                                <option value="price_desc" @selected($sort === 'price_desc')>Giá cao → thấp</option>
                            </select>
                            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 6 5 5 5-5"/></svg>
                        </div>
                    </form>

                    @if ($isFiltering && !$category)
                        <span class="mp-filter-chip">
                            @if ($search !== '' && !$category)
                                <strong>“{{ $search }}”</strong>
                            @endif
                            <a href="{{ route('home') }}#san-pham" aria-label="Xóa bộ lọc tìm kiếm"><svg width="16" height="16" viewBox="0 0 16 16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m4 4 8 8m0-8-8 8"/></svg> Xóa lọc</a>
                        </span>
                    @endif
                </div>
            </div>

            @if ($products->isEmpty())
                <div class="mp-empty-state">
                    <svg width="112" height="88" viewBox="0 0 112 88" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                        <ellipse cx="54" cy="78" rx="41" ry="5" fill="var(--color-surface-muted)" stroke="none"/>
                        <path d="M15 37h75l-9 32q-1 5-7 5H32q-6 0-8-5Z" fill="var(--color-accent-hover)"/>
                        <path d="m26 35 15-24m33 24L57 11M38 50l3 12m11-12v12m14-12-2 12"/>
                        <rect x="10" y="31" width="84" height="11" rx="5" fill="var(--color-surface)"/>
                        <circle cx="80" cy="26" r="18" fill="var(--color-tint)"/>
                        <path d="m93 39 12 13" stroke-width="7"/>
                        <path d="M71 24q2-6 9-7"/>
                    </svg>
                    @if ($search !== '')
                        <h3>Không tìm thấy sản phẩm phù hợp.</h3>
                        <p class="muted">Không có sản phẩm nào khớp với “{{ $search }}”. Hãy thử từ khóa ngắn hơn hoặc quay lại toàn bộ danh mục.</p>
                        <a class="button" href="{{ route('home') }}#san-pham">Xem tất cả sản phẩm</a>
                    @else
                        <h3>Hiện chưa có sản phẩm nào đang bán.</h3>
                    @endif
                </div>
            @else
                <p class="muted">Ảnh danh mục chỉ để minh họa. Chọn sản phẩm để xem quy cách và tồn kho từng mã.</p>
                <ul class="mp-product-grid">
                    @foreach ($products as $product)
                        <x-market-card :product="$product" :quick-add="true" />
                    @endforeach
                </ul>

                <x-pagination :paginator="$products->fragment('san-pham')" label="Phân trang sản phẩm" unit="sản phẩm" />
            @endif
        </section>

        @if (!$isFiltering && $products->onFirstPage())
            <a class="home-apartment" href="{{ route('explore.3d') }}">
                <img src="{{ asset('living/preview.webp') }}" loading="lazy" width="232" height="148" alt="">
                <span><strong>Mua sắm theo từng góc nhà</strong>Khám phá căn hộ 3D <span aria-hidden="true">↗</span></span>
            </a>
        @endif

        @unless ($isFiltering)
                <div class="mp-hero-side">
                    <a class="mp-promo-photo" href="{{ route('home', ['q' => 'Kem']) }}#san-pham">
                        <img src="{{ asset('images/banners/promo-personal.jpg') }}" alt="Chăm sóc cá nhân hằng ngày" loading="lazy">
                        <div class="mp-promo-overlay">
                            <span class="mp-promo-tag">Chăm sóc cá nhân</span>
                            <strong>Kem đánh răng &amp; bàn chải</strong>
                        </div>
                    </a>
                    <a class="mp-promo-photo" href="{{ route('home', ['q' => 'BAG']) }}#san-pham">
                        <img src="{{ asset('images/banners/promo-bundle.jpg') }}" alt="Túi đựng và giỏ sắp xếp tiện lợi" loading="lazy">
                        <div class="mp-promo-overlay">
                            <span class="mp-promo-tag">Tiện ích hằng ngày</span>
                            <strong>Túi đựng &amp; giỏ gọn nhà</strong>
                        </div>
                    </a>
                </div>
        @endunless
    </div>
@endsection
