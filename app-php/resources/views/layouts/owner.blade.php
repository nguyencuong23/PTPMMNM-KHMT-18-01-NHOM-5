<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $pageTitle = trim($__env->yieldContent('title'));
        $fullTitle = $pageTitle !== '' ? $pageTitle.' · Tiệm Thiết Yếu' : 'Tiệm Thiết Yếu · Siêu thị đồ thiết yếu hằng ngày';
    @endphp
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="@yield('meta_description', 'Tiệm Thiết Yếu — Siêu thị trực tuyến chuyên đồ dùng thiết yếu hằng ngày, giá niêm yết rõ ràng, giao nhanh và gợi ý mua cùng thông minh.')">
    <meta name="theme-color" content="#047857">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Tiệm Thiết Yếu">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="@yield('meta_description', 'Tiệm Thiết Yếu — Siêu thị trực tuyến chuyên đồ dùng thiết yếu hằng ngày, giá niêm yết rõ ràng, giao nhanh và gợi ý mua cùng thông minh.')">
    <meta property="og:image" content="{{ asset('images/banners/hero-essentials.jpg') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('tokens.css') }}?v={{ filemtime(public_path('tokens.css')) }}">
    <link rel="stylesheet" href="{{ asset('shop.css') }}?v={{ filemtime(public_path('shop.css')) }}">
    @php
        $isAdmin = request()->routeIs('admin', 'admin.*');
        $theme = $isAdmin ? 'admin-theme.css' : 'store-theme.css';
        $miniCartItems = (! $isAdmin && auth()->check())
            ? auth()->user()->cartItems()->with('product')->latest('id')->get()
            : collect();
        $cartCount = $isAdmin
            ? (auth()->user()?->cartItems()->sum('quantity') ?? 0)
            : (int) $miniCartItems->sum('quantity');
        $miniCartTotal = (float) $miniCartItems->sum(fn ($item) => $item->lineTotal());
        $headerQuery = request()->query('q', '');
    @endphp
    <link rel="stylesheet" href="{{ asset($theme) }}?v={{ filemtime(public_path($theme)) }}">
    <link rel="stylesheet" href="{{ asset('pages.css') }}?v={{ filemtime(public_path('pages.css')) }}">
    @stack('scripts')
</head>
<body @class(['is-storefront' => ! $isAdmin, 'is-admin' => $isAdmin])>
    <a class="skip-link" href="#main">Đến nội dung</a>

    @if ($isAdmin)
        <header class="site-header">
            <div class="wrap header-inner wrap-admin">
                <a class="brand" href="{{ route('home') }}">
                    <svg width="36" height="36" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 16h28v19H6z" fill="var(--color-tint-strong)"/>
                        <path d="M12 35V23h9v12m4-12h5v6h-5z" fill="var(--color-surface)"/>
                        <path d="M3 15 8 5h24l5 10v2a4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0A4.25 4.25 0 0 1 3 17z" fill="var(--color-accent-soft)"/>
                        <path d="M11.5 17 14 5h6v12a4.25 4.25 0 0 1-8.5 0Zm17 0L26 5h6l5 10v2a4.25 4.25 0 0 1-8.5 0Z" fill="var(--color-primary)"/>
                    </svg>
                    Tiệm Thiết Yếu
                </a>
                <nav class="nav" aria-label="Điều hướng chính">
                    <a href="{{ route('home') }}#san-pham">Xem cửa hàng</a>
                    <a href="{{ route('cart') }}">Giỏ hàng ({{ $cartCount }})</a>
                    <a href="{{ route('orders.index') }}">Đơn mua</a>
                    <a href="{{ route('admin') }}" aria-current="page">Quản trị</a>
                    <div class="account-tools">
                        <p class="nav-account">{{ auth()->user()->name }}</p>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="sign-out" type="submit" title="Đăng xuất">
                                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5M9 12h12m-5-5 5 5-5 5"/>
                                </svg>
                                <span class="sr-only">Đăng xuất</span>
                            </button>
                        </form>
                    </div>
                </nav>
            </div>
        </header>
    @else
        <header class="site-header mp-header">
            <div class="mp-topbar">
                <div class="wrap mp-topbar-inner">
                    <div class="mp-topbar-left">
                        <span>Hàng thiết yếu chính hãng</span>
                        <span class="mp-sep" aria-hidden="true">•</span>
                        <span>Giao nhanh nội thành</span>
                        <span class="mp-sep" aria-hidden="true">•</span>
                        <span>Đổi trả trong 7 ngày</span>
                    </div>
                    <nav class="mp-topbar-right" aria-label="Tài khoản và tiện ích">
                        @auth
                            <a href="{{ route('orders.index') }}" @if(request()->routeIs('orders.index', 'orders.show')) aria-current="page" @endif>Đơn mua của tôi</a>
                            @if (auth()->user()->is_owner)
                                <a href="{{ route('admin') }}">Kênh người bán</a>
                            @endif
                            <p class="nav-account">{{ auth()->user()->name }}</p>
                            <form method="POST" action="{{ route('logout') }}" class="mp-logout-form">
                                @csrf
                                <button type="submit" class="mp-topbar-btn">Đăng xuất</button>
                            </form>
                        @else
                            <a href="{{ route('register') }}">Đăng ký</a>
                            <span class="mp-sep" aria-hidden="true">|</span>
                            <a href="{{ route('login') }}">Đăng nhập</a>
                        @endauth
                    </nav>
                </div>
            </div>

            <div class="mp-mainbar">
                <div class="wrap mp-mainbar-inner">
                    <a class="brand mp-brand" href="{{ route('home') }}">
                        <svg width="36" height="36" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 16h28v19H6z" fill="var(--color-tint-strong)"/>
                            <path d="M12 35V23h9v12m4-12h5v6h-5z" fill="var(--color-surface)"/>
                            <path d="M3 15 8 5h24l5 10v2a4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0A4.25 4.25 0 0 1 3 17z" fill="var(--color-accent-soft)"/>
                            <path d="M11.5 17 14 5h6v12a4.25 4.25 0 0 1-8.5 0Zm17 0L26 5h6l5 10v2a4.25 4.25 0 0 1-8.5 0Z" fill="var(--color-primary)"/>
                        </svg>
                        <span>Tiệm Thiết Yếu</span>
                    </a>

                    <div class="mp-search-wrap" data-search-suggest data-suggest-url="{{ route('products.suggest') }}" data-home-url="{{ route('home') }}">
                        <form class="mp-search" role="search" method="get" action="{{ route('home') }}#san-pham">
                            <label class="sr-only" for="global-product-search">Tìm kiếm sản phẩm</label>
                            <input
                                id="global-product-search"
                                name="q"
                                type="search"
                                value="{{ is_string($headerQuery) ? $headerQuery : '' }}"
                                placeholder="Tìm kem đánh răng, bàn chải, túi, cốc, đèn, mã sản phẩm..."
                                autocomplete="off"
                                role="combobox"
                                aria-autocomplete="list"
                                aria-expanded="false"
                                aria-controls="global-search-suggestions"
                            >
                            <button class="mp-search-btn" type="submit" aria-label="Tìm kiếm">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                                </svg>
                                <span>Tìm</span>
                            </button>
                        </form>
                        <div id="global-search-suggestions" class="mp-suggest-panel" data-suggest-panel role="listbox" aria-label="Gợi ý tìm kiếm" hidden></div>
                        @if (request()->routeIs('home'))
                            <div class="mp-hot-keywords" aria-label="Từ khóa phổ biến">
                                <a href="{{ route('home', ['q' => 'Kem đánh răng']) }}#san-pham">Kem đánh răng</a>
                                <a href="{{ route('home', ['q' => 'Bàn chải']) }}#san-pham">Bàn chải</a>
                                <a href="{{ route('home', ['q' => 'BAG']) }}#san-pham">Túi đựng</a>
                                <a href="{{ route('home', ['q' => 'MUG']) }}#san-pham">Cốc & ly</a>
                                <a href="{{ route('home', ['q' => 'LIGHT']) }}#san-pham">Đèn trang trí</a>
                                <a href="{{ route('home', ['q' => 'CLOCK']) }}#san-pham">Đồng hồ</a>
                            </div>
                        @endif
                    </div>

                    <div class="mp-actions">
                        <div class="mp-cart-wrap" data-mini-cart>
                            <button
                                type="button"
                                class="mp-cart-btn @if(request()->routeIs('cart')) is-active @endif"
                                data-mini-cart-trigger
                                aria-expanded="false"
                                aria-controls="header-mini-cart"
                                aria-label="Giỏ hàng ({{ $cartCount }} sản phẩm)"
                            >
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 3h3l3 13h11l3-10H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/>
                                </svg>
                                <span class="mp-cart-label">Giỏ hàng</span>
                                <span class="mp-cart-badge">{{ $cartCount }}</span>
                            </button>

                            <div id="header-mini-cart" class="mp-mini-cart" data-mini-cart-panel role="region" aria-label="Xem nhanh giỏ hàng" hidden>
                                <div class="mp-mini-cart-head">
                                    <strong>Sản phẩm mới thêm</strong>
                                    @if ($cartCount > 0)
                                        <span class="mp-mini-cart-count">{{ $cartCount }} sản phẩm</span>
                                    @endif
                                </div>

                                @guest
                                    <div class="mp-mini-cart-empty">
                                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 3h3l3 13h11l3-10H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/>
                                        </svg>
                                        <p>Đăng nhập để xem giỏ hàng và lưu sản phẩm của bạn.</p>
                                        <a class="button mp-mini-cart-cta" href="{{ route('login') }}">Đăng nhập</a>
                                    </div>
                                @elseif ($miniCartItems->isEmpty())
                                    <div class="mp-mini-cart-empty">
                                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 3h3l3 13h11l3-10H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/>
                                        </svg>
                                        <p>Chưa có sản phẩm nào trong giỏ hàng.</p>
                                        <a class="button mp-mini-cart-cta" href="{{ route('home') }}#san-pham">Mua sắm ngay</a>
                                    </div>
                                @else
                                    <ul class="mp-mini-cart-list">
                                        @foreach ($miniCartItems->take(5) as $miniItem)
                                            @php
                                                $miniProduct = $miniItem->product;
                                                $miniIsEssentials = $miniProduct && in_array($miniProduct->name, ['Kem đánh răng', 'Kem đánh răng thượng hạng', 'Bàn chải đánh răng', 'Bàn chải'], true);
                                                $miniTile = $miniProduct ? $miniProduct->catalogTile() : 40;
                                                $miniSheet = $miniTile < 16 ? 0 : ($miniTile < 41 ? 1 : 2);
                                                $miniSize = $miniSheet === 0 ? 4 : 5;
                                                $miniIdx = $miniTile - [0, 16, 41][$miniSheet];
                                            @endphp
                                            <li>
                                                <a class="mp-mini-cart-item" href="{{ $miniProduct ? route('products.show', $miniProduct) : route('cart') }}">
                                                    <span class="mp-suggest-thumb" aria-hidden="true">
                                                        @if ($miniIsEssentials)
                                                            <img src="{{ asset('images/essentials.jpg') }}" alt="" style="width:100%;height:100%;object-fit:cover">
                                                        @elseif ($miniProduct)
                                                            <img src="{{ asset("images/catalog-$miniSheet.webp") }}" alt="" style="width:{{ $miniSize * 100 }}%;left:-{{ ($miniIdx % $miniSize) * 100 }}%;top:-{{ intdiv($miniIdx, $miniSize) * 100 }}%">
                                                        @endif
                                                    </span>
                                                    <span class="mp-mini-cart-meta">
                                                        <strong class="mp-mini-cart-name">{{ $miniProduct?->name ?? 'Sản phẩm đã ngừng bán' }}</strong>
                                                        <span class="mp-mini-cart-qty">Số lượng: {{ $miniItem->quantity }}</span>
                                                    </span>
                                                    <span class="mp-mini-cart-price">{{ $miniItem->formattedLineTotal() }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <div class="mp-mini-cart-foot">
                                        <div class="mp-mini-cart-total">
                                            @if ($miniCartItems->count() > 5)
                                                <span class="mp-mini-cart-more">Còn {{ $miniCartItems->count() - 5 }} sản phẩm khác</span>
                                            @else
                                                <span class="mp-mini-cart-more">Tạm tính</span>
                                            @endif
                                            <strong>{{ \App\Models\InvoiceItem::formatMoney($miniCartTotal) }} VNĐ</strong>
                                        </div>
                                        <a class="button mp-mini-cart-cta" href="{{ route('cart') }}">Xem giỏ hàng</a>
                                    </div>
                                @endguest
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>
    @endif

    @if (($replayProductForm ?? true) && ! request()->routeIs('login', 'register') && (session('error') || $errors->any()))
        @php
            $formError = session('error') ?: $errors->first('mail') ?: $errors->first('token');
        @endphp
        <x-toast :message="$formError ?: 'Vui lòng kiểm tra các trường được báo lỗi.'" error />
    @elseif (session('status'))
        <x-toast :message="session('status')" />
    @endif

    <main id="main" tabindex="-1">
        @yield('content')
    </main>

    @if (request()->routeIs('admin', 'admin.products.index', 'admin.invoices.index'))
        <x-editor-dialog />
    @endif

    @if ($isAdmin)
        <footer class="site-footer">
            <div class="wrap wrap-admin">Tiệm Thiết Yếu · Khu vực quản trị</div>
        </footer>
    @else
        <footer class="site-footer mp-footer">
            <div class="wrap mp-footer-grid">
                <div>
                    <p class="mp-footer-brand">Tiệm Thiết Yếu</p>
                    <p class="muted">Cửa hàng trực tuyến chuyên đồ dùng thiết yếu hằng ngày: giá niêm yết rõ ràng, giao nhanh, gợi ý mua cùng thông minh.</p>
                </div>
                <div>
                    <h3>Mua sắm</h3>
                    <ul>
                        <li><a href="{{ route('home') }}#san-pham">Tất cả sản phẩm</a></li>
                        <li><a href="{{ route('cart') }}">Giỏ hàng của bạn</a></li>
                        @auth
                            <li><a href="{{ route('orders.index') }}">Theo dõi đơn mua</a></li>
                        @else
                            <li><a href="{{ route('login') }}">Đăng nhập tài khoản</a></li>
                            <li><a href="{{ route('register') }}">Đăng ký thành viên</a></li>
                        @endauth
                    </ul>
                </div>
                <div>
                    <h3>Cam kết dịch vụ</h3>
                    <ul>
                        <li>Hàng thiết yếu kiểm duyệt kỹ</li>
                        <li>Miễn phí đổi trả trong 7 ngày</li>
                        <li>Hỗ trợ hủy đơn linh hoạt trước khi giao</li>
                    </ul>
                </div>
            </div>
            <div class="mp-footer-bottom">
                <div class="wrap">© {{ date('Y') }} Tiệm Thiết Yếu · Sàn mua sắm hàng thiết yếu</div>
            </div>
        </footer>
        <script defer src="{{ asset('search-suggest.js') }}?v={{ filemtime(public_path('search-suggest.js')) }}"></script>
        <script defer src="{{ asset('mini-cart.js') }}?v={{ filemtime(public_path('mini-cart.js')) }}"></script>
    @endif
</body>
</html>
