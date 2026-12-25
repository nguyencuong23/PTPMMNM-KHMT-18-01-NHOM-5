@extends('layouts.owner')

@section('title', 'Trang chủ')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('market.css') }}?v={{ filemtime(public_path('market.css')) }}">
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
    <script defer src="{{ asset('category-carousel.js') }}?v={{ filemtime(public_path('category-carousel.js')) }}"></script>
    <script defer src="{{ asset('tableware.js') }}?v={{ filemtime(public_path('tableware.js')) }}"></script>
@endpush

@section('content')
    @php
        $sort = $sort ?? 'newest';
        $priceRange = $priceRange ?? '';
        $categories = $categories ?? collect();
        $activeCategory = $activeCategory ?? null;
        $isFiltering = $activeCategory !== null || $search !== '' || $priceRange !== '' || $sort !== 'newest';
        $categoryIcons = [
            'DM01' => 'festive',
            'DM02' => 'decor',
            'DM03' => 'clock',
            'DM04' => 'lamp',
            'DM05' => 'bag',
            'DM06' => 'kitchen',
            'DM07' => 'gift',
            'DM08' => 'toys',
            'DM09' => 'garden',
            'DM10' => 'storage-box',
            'DM11' => 'stationery',
            'DM12' => 'tech',
            'DM13' => 'appliances',
            'DM14' => 'personal',
            'DM15' => 'outdoor',
            'DM16' => 'mug',
        ];
        $activeIcon = $activeCategory ? ($categoryIcons[strtoupper((string) $activeCategory->code)] ?? 'default') : null;
    @endphp

    <div class="wrap mp-home">
        {{-- Infinite Circular Category Bar backed by categories table --}}
        <section class="mp-cat-panel" aria-label="Danh mục sản phẩm" data-cat-carousel>
            <button type="button" class="mp-cat-nav" data-cat-prev aria-label="Xem danh mục trước" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <div class="mp-cat-viewport" data-cat-viewport>
                <div class="mp-cat-list" data-cat-track>
                    @php
                        $isAllActive = $activeCategory === null && $search === '';
                    @endphp
                    <a class="mp-cat-item @if($isAllActive) is-active @endif" href="{{ route('home') }}#san-pham" @if($isAllActive) aria-current="true" @endif>
                        <span class="mp-cat-icon" aria-hidden="true">
                            @include('components.category-art', ['icon' => 'all'])
                        </span>
                        <span>Tất cả</span>
                    </a>
                    @foreach ($categories as $cat)
                        @php
                            $catActive = $activeCategory?->id === $cat->id;
                            $catIcon = $categoryIcons[strtoupper((string) $cat->code)] ?? 'default';
                            $href = route('home', ['category' => $cat->slug]).'#san-pham';
                        @endphp
                        <a class="mp-cat-item @if($catActive) is-active @endif" href="{{ $href }}" @if($catActive) aria-current="true" @endif>
                            <span class="mp-cat-icon" aria-hidden="true">
                                @include('components.category-art', ['icon' => $catIcon])
                            </span>
                            <span>{{ $cat->name }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            <button type="button" class="mp-cat-nav" data-cat-next aria-label="Xem danh mục tiếp theo" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        </section>

        @if (!$isFiltering && $products->onFirstPage() && $products->isNotEmpty())
            @php
                $kitchenSlug = $categories->first(fn ($c) => strtoupper((string) $c->code) === 'DM06')?->slug;
            @endphp
            <x-tableware :category-slug="$kitchenSlug" />
        @endif

        {{-- Product Catalog Section --}}
        <section id="san-pham" class="mp-catalog">
            <div class="mp-section-bar">
                <div class="mp-section-title">
                    @if ($isFiltering || !$products->onFirstPage() || $products->isEmpty())
                        <h1>
                            @if ($activeCategory)
                                @include('components.category-art', ['icon' => $activeIcon])
                            @endif
                            {{ $activeCategory?->name ?? ($search !== '' ? 'Kết quả tìm kiếm' : 'Tất cả sản phẩm') }}
                        </h1>
                    @else
                        <h2>Tất cả sản phẩm</h2>
                    @endif
                    @if ($products->isNotEmpty())
                        <span class="mp-count-pill">{{ number_format($products->total(), 0, ',', '.') }} sản phẩm{{ $search !== '' && !$activeCategory ? ' phù hợp' : '' }}</span>
                    @endif
                </div>

                @if ($activeCategory)
                    <a class="catalog-reset" href="{{ route('home') }}#san-pham" aria-label="Xóa bộ lọc danh mục">Xóa lọc</a>
                @endif
                <div class="mp-catalog-controls">
                    <form class="mp-catalog-filters" method="get" action="{{ route('home') }}#san-pham">
                        @if ($activeCategory)
                            <input type="hidden" name="category" value="{{ $activeCategory->slug }}">
                        @endif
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

                    @if ($isFiltering && !$activeCategory)
                        <span class="mp-filter-chip">
                            @if ($search !== '')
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
                    @elseif ($activeCategory)
                        <h3>Chưa có sản phẩm trong danh mục này.</h3>
                        <p class="muted">Hãy chọn danh mục khác hoặc quay lại toàn bộ sản phẩm đang bán.</p>
                        <a class="button" href="{{ route('home') }}#san-pham">Xem tất cả sản phẩm</a>
                    @else
                        <h3>Hiện chưa có sản phẩm nào đang bán.</h3>
                    @endif
                </div>
            @else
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
                    <a class="mp-promo-photo" href="{{ route('home', ['q' => 'Kem đánh răng']) }}#san-pham">
                        <img src="{{ asset('images/banners/promo-personal.jpg') }}" alt="Chăm sóc cá nhân hằng ngày" loading="lazy">
                        <div class="mp-promo-overlay">
                            <span class="mp-promo-tag">Chăm sóc cá nhân</span>
                            <strong>Kem đánh răng &amp; bàn chải</strong>
                        </div>
                    </a>
                    <a class="mp-promo-photo" href="{{ route('home', ['q' => 'Túi']) }}#san-pham">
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
