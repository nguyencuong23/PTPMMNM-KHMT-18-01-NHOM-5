@extends('layouts.owner')

@section('title', 'Trang chủ')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('market.css') }}?v={{ filemtime(public_path('market.css')) }}">
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
    <script defer src="{{ asset('market-slider.js') }}?v={{ filemtime(public_path('market-slider.js')) }}"></script>
@endpush

@section('content')
    @php
        $heroSlides = [
            [
                'image' => asset('images/banners/hero-essentials.jpg'),
                'alt' => 'Bộ đồ dùng thiết yếu hằng ngày: khăn bông, bàn chải tre, kem đánh răng',
                'eyebrow' => 'Siêu thị thiết yếu',
                'title' => 'Đồ dùng mỗi ngày, giá niêm yết rõ ràng',
                'desc' => 'Chọn nhanh các mặt hàng thiết yếu cho gia đình, kiểm tra trạng thái còn hàng trực tiếp.',
                'cta' => 'Mua sắm ngay',
                'href' => '#san-pham',
            ],
            [
                'image' => asset('images/banners/hero-homecare.jpg'),
                'alt' => 'Góc nhà gọn gàng với đèn bàn, cốc gốm, giỏ đựng và phụ kiện gia dụng',
                'eyebrow' => 'Gia dụng & góc nhà',
                'title' => 'Góc sống gọn gàng từ những món nhỏ',
                'desc' => 'Khám phá đèn trang trí, cốc sứ, đồng hồ treo tường và hộp đựng tiện lợi cho mọi không gian.',
                'cta' => 'Xem đồ gia dụng',
                'href' => route('home', ['q' => 'LIGHT']).'#san-pham',
            ],
            [
                'image' => asset('images/banners/promo-bundle.jpg'),
                'alt' => 'Combo sản phẩm thiết yếu được đóng gói gọn gàng trong giỏ mây',
                'eyebrow' => 'Gợi ý mua cùng',
                'title' => 'Đặt gọn trong một lượt, gợi ý món hay đi kèm',
                'desc' => 'Giỏ hàng tự động đề xuất các sản phẩm thường được khách chọn cùng nhau.',
                'cta' => 'Mở giỏ hàng',
                'href' => route('cart'),
            ],
        ];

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
    @endphp

    <div class="wrap mp-home">
        {{-- Photographic Hero Slider + Visual Promo Banners --}}
        <section class="mp-hero-bento" aria-label="Chương trình nổi bật">
            <div class="mp-slider" data-hero-slider tabindex="0" aria-roledescription="carousel" aria-label="Banner nổi bật">
                <div class="mp-slider-viewport">
                    <div class="mp-slider-track" data-slider-track>
                        @foreach ($heroSlides as $i => $slide)
                            <article class="mp-slide @if($i === 0) is-active @endif" data-slide aria-hidden="{{ $i === 0 ? 'false' : 'true' }}">
                                <img
                                    class="mp-slide-img"
                                    src="{{ $slide['image'] }}"
                                    alt="{{ $slide['alt'] }}"
                                    @if($i === 0) fetchpriority="high" @else loading="lazy" @endif
                                >
                                <div class="mp-slide-scrim" aria-hidden="true"></div>
                                <div class="mp-slide-caption">
                                    <span class="mp-slide-eyebrow">{{ $slide['eyebrow'] }}</span>
                                    @if ($i === 0)
                                        <h1>{{ $slide['title'] }}</h1>
                                    @else
                                        <h2>{{ $slide['title'] }}</h2>
                                    @endif
                                    <p>{{ $slide['desc'] }}</p>
                                    <a class="mp-slide-cta" href="{{ $slide['href'] }}">
                                        {{ $slide['cta'] }}
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M5 12h14m-6-6 6 6-6 6"/>
                                        </svg>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                <button class="mp-slider-arrow mp-slider-prev" type="button" data-slider-prev aria-label="Banner trước">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                </button>
                <button class="mp-slider-arrow mp-slider-next" type="button" data-slider-next aria-label="Banner tiếp theo">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </button>

                <div class="mp-slider-dots" role="tablist" aria-label="Chọn banner">
                    @foreach ($heroSlides as $i => $slide)
                        <button
                            class="mp-slider-dot @if($i === 0) is-active @endif"
                            type="button"
                            role="tab"
                            data-slider-dot
                            aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                            aria-label="Banner {{ $i + 1 }}: {{ $slide['title'] }}"
                        ></button>
                    @endforeach
                </div>
                <span class="sr-only" aria-live="polite" data-slider-status></span>
            </div>

            <div class="mp-hero-side">
                <a class="mp-promo-photo" href="{{ route('home', ['q' => 'Kem']) }}#san-pham">
                    <img src="{{ asset('images/banners/promo-personal.jpg') }}" alt="Chăm sóc cá nhân hằng ngày" loading="eager">
                    <div class="mp-promo-overlay">
                        <span class="mp-promo-tag">Chăm sóc cá nhân</span>
                        <strong>Kem đánh răng &amp; bàn chải</strong>
                    </div>
                </a>
                <a class="mp-promo-photo" href="{{ route('home', ['q' => 'BAG']) }}#san-pham">
                    <img src="{{ asset('images/banners/promo-bundle.jpg') }}" alt="Túi đựng và giỏ sắp xếp tiện lợi" loading="eager">
                    <div class="mp-promo-overlay">
                        <span class="mp-promo-tag">Tiện ích hằng ngày</span>
                        <strong>Túi đựng &amp; giỏ gọn nhà</strong>
                    </div>
                </a>
            </div>
        </section>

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
                            @switch($cat['icon'])
                                @case('all')
                                    {{-- Catalog 4-tile grid --}}
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="3" width="7.5" height="7.5" rx="2"/>
                                        <rect x="13.5" y="3" width="7.5" height="7.5" rx="2"/>
                                        <rect x="3" y="13.5" width="7.5" height="7.5" rx="2"/>
                                        <rect x="13.5" y="13.5" width="7.5" height="7.5" rx="2"/>
                                    </svg>
                                    @break
                                @case('toothpaste')
                                    {{-- Toothpaste tube with cap & stripe --}}
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M15.5 4.5 19.5 8.5 9.5 18.5 5 19l.5-4.5 10-10Z"/>
                                        <path d="m17.5 2.5 4 4-2 2-4-4 2-2Z"/>
                                        <path d="M5 19 3 21"/>
                                        <path d="M10.5 11.5 12.5 13.5"/>
                                    </svg>
                                    @break
                                @case('toothbrush')
                                    {{-- Toothbrush with bristles --}}
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 20 17.5 6.5a1.5 1.5 0 0 1 2.1 2.1L6.1 22"/>
                                        <path d="m12.5 7.5 4 4"/>
                                        <path d="m14.2 5.8 1.8 1.8"/>
                                        <path d="m10.8 9.2 1.8 1.8"/>
                                        <path d="m15.9 4.1 1.8 1.8"/>
                                    </svg>
                                    @break
                                @case('bag')
                                    {{-- Shopping / lunch tote bag --}}
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M6 8h12l1.2 11.2A2 2 0 0 1 17.2 21H6.8a2 2 0 0 1-2-1.8L6 8Z"/>
                                        <path d="M9 8V6a3 3 0 0 1 6 0v2"/>
                                        <path d="M9.5 12.5h5"/>
                                    </svg>
                                    @break
                                @case('mug')
                                    {{-- Ceramic mug with handle & steam --}}
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 9h12v7a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4V9Z"/>
                                        <path d="M16 11h2a2.5 2.5 0 0 1 0 5h-2"/>
                                        <path d="M8 5.5c0-1 .8-1.5.8-2.5"/>
                                        <path d="M12 5.5c0-1 .8-1.5.8-2.5"/>
                                    </svg>
                                    @break
                                @case('lamp')
                                    {{-- Desk lamp / decorative light --}}
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M8 4h8l2.5 7.5h-13L8 4Z"/>
                                        <path d="M12 11.5V20"/>
                                        <path d="M8 20h8"/>
                                        <path d="M15 11.5v2.5"/>
                                    </svg>
                                    @break
                                @case('storage-box')
                                    {{-- Storage box with lid --}}
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="4" rx="1"/>
                                        <path d="M5 9v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9"/>
                                        <path d="M10 13h4"/>
                                    </svg>
                                    @break
                                @default
                                    {{-- Wall clock --}}
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="9"/>
                                        <path d="M12 7v5l3.5 2"/>
                                    </svg>
                            @endswitch
                        </span>
                        <span>{{ $cat['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Product Catalog Section --}}
        @php
            $sort = $sort ?? 'newest';
            $priceRange = $priceRange ?? '';
            $baseFilterParams = array_filter([
                'q' => $search !== '' ? $search : null,
                'sort' => $sort !== 'newest' ? $sort : null,
                'price' => $priceRange !== '' ? $priceRange : null,
            ], fn ($value): bool => $value !== null);
        @endphp
        <section id="san-pham" class="mp-catalog">
            <div class="mp-section-bar">
                <div class="mp-section-title">
                    <h2>{{ $search !== '' ? 'Kết quả tìm kiếm' : 'Sản phẩm đang bán' }}</h2>
                    @if ($products->isNotEmpty())
                        <span class="mp-count-pill">{{ $products->total() }} sản phẩm{{ $search !== '' ? ' phù hợp' : '' }}</span>
                    @endif
                </div>

                <div class="mp-catalog-controls">
                    <form class="mp-catalog-filters" method="get" action="{{ route('home') }}#san-pham">
                        @if ($search !== '')
                            <input type="hidden" name="q" value="{{ $search }}">
                        @endif
                        <label class="sr-only" for="catalog-price-filter">Lọc theo khoảng giá</label>
                        <select id="catalog-price-filter" name="price" class="mp-control-select" onchange="this.form.submit()">
                            <option value="" @selected($priceRange === '')>Mọi mức giá</option>
                            <option value="under_50" @selected($priceRange === 'under_50')>Dưới 50.000 đ</option>
                            <option value="50_200" @selected($priceRange === '50_200')>50.000 – 200.000 đ</option>
                            <option value="over_200" @selected($priceRange === 'over_200')>Trên 200.000 đ</option>
                        </select>

                        <label class="sr-only" for="catalog-sort">Sắp xếp sản phẩm</label>
                        <select id="catalog-sort" name="sort" class="mp-control-select" onchange="this.form.submit()">
                            <option value="newest" @selected($sort === 'newest')>Mới nhất</option>
                            <option value="price_asc" @selected($sort === 'price_asc')>Giá thấp → cao</option>
                            <option value="price_desc" @selected($sort === 'price_desc')>Giá cao → thấp</option>
                        </select>
                    </form>

                    @if ($search !== '' || $priceRange !== '' || $sort !== 'newest')
                        <span class="mp-filter-chip">
                            @if ($search !== '')
                                Từ khóa: <strong>{{ $search }}</strong>
                            @endif
                            <a href="{{ route('home') }}#san-pham" aria-label="Xóa bộ lọc tìm kiếm">× Xóa lọc</a>
                        </span>
                    @endif
                </div>
            </div>

            @if ($products->isEmpty())
                <div class="mp-empty-state">
                    <img src="{{ asset('images/basket.svg') }}" width="160" height="120" alt="">
                    @if ($search !== '')
                        <h3>Không tìm thấy sản phẩm phù hợp.</h3>
                        <p class="muted">Không có sản phẩm nào khớp với “{{ $search }}”. Hãy thử từ khóa ngắn hơn hoặc quay lại toàn bộ danh mục.</p>
                        <a class="button" href="{{ route('home') }}#san-pham">Xem tất cả sản phẩm</a>
                    @else
                        <h3>Hiện chưa có sản phẩm nào đang bán.</h3>
                    @endif
                </div>
            @else
                <ul class="mp-product-grid">
                    @foreach ($products as $product)
                        @php($stock = $product->stockSummary())
                        <li class="mp-card">
                            <div class="mp-card-media">
                                <x-catalog-photo :product="$product" />
                                @if ($stock['level'] === 'low')
                                    <span class="mp-card-stock-tag is-low">Sắp hết</span>
                                @elseif ($stock['level'] === 'out')
                                    <span class="mp-card-stock-tag is-out">Hết hàng</span>
                                @endif
                            </div>
                            <div class="mp-card-body">
                                <div class="mp-card-meta">
                                    <span class="mp-card-cat">{{ $product->categoryLabel() }}</span>
                                    <span class="mp-card-sku">{{ $product->stock_code }}</span>
                                </div>
                                <h3 class="mp-card-title">
                                    <a href="{{ route('products.show', $product) }}">{{ $product->displayName() }}</a>
                                </h3>
                                <div class="mp-card-foot">
                                    <p class="mp-card-price">{{ $product->formattedUnitPrice() }}</p>
                                    <div class="mp-card-foot-right">
                                        <span class="mp-card-status is-{{ $stock['level'] }}">{{ $stock['label'] }}</span>
                                        @if (auth()->check() && $stock['qty'] > 0)
                                            <form class="mp-quick-add-form" method="post" action="{{ route('cart.add', $product) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="mp-quick-add-btn"
                                                    title="Thêm nhanh vào giỏ"
                                                    aria-label="Thêm {{ $product->displayName() }} vào giỏ hàng"
                                                >
                                                    <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M12 5v14M5 12h14"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                                <div class="mp-stock-meter" aria-hidden="true">
                                    <span class="mp-stock-fill is-{{ $stock['level'] }}" style="width: {{ $stock['percent'] }}%"></span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <x-pagination :paginator="$products->fragment('san-pham')" label="Phân trang sản phẩm" unit="sản phẩm" />
            @endif
        </section>
    </div>
@endsection
