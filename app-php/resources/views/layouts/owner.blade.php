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
    <meta name="description" content="@yield('meta_description', 'Tiệm Thiết Yếu — Siêu thị trực tuyến chuyên đồ dùng thiết yếu hằng ngày, giá niêm yết rõ ràng và gợi ý mua cùng thông minh.')">
    <meta name="theme-color" content="#047857">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Tiệm Thiết Yếu">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="@yield('meta_description', 'Tiệm Thiết Yếu — Siêu thị trực tuyến chuyên đồ dùng thiết yếu hằng ngày, giá niêm yết rõ ràng và gợi ý mua cùng thông minh.')">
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
            ? auth()->user()->cartItems()->with(['product','sku.product'])->latest('id')->get()
            : collect();
        $cartCount = $isAdmin
            ? (auth()->user()?->cartItems()->sum('quantity') ?? 0)
            : (int) $miniCartItems->sum('quantity');
        $miniCartTotal = (float) $miniCartItems->sum(fn ($item) => $item->lineTotal());
        $headerQuery = request()->query('q', '');
    @endphp
    <link rel="stylesheet" href="{{ asset($theme) }}?v={{ filemtime(public_path($theme)) }}">
    <link rel="stylesheet" href="{{ asset('pages.css') }}?v={{ filemtime(public_path('pages.css')) }}">
    <link rel="stylesheet" href="{{ asset('motion.css') }}?v={{ filemtime(public_path('motion.css')) }}">
    <script defer src="{{ asset('motion.js') }}?v={{ filemtime(public_path('motion.js')) }}"></script>
    @stack('scripts')
</head>
<body @class(['is-storefront' => ! $isAdmin, 'is-admin' => $isAdmin])>
    @if (config('app.preview'))
        <div class="shop-preview">Môi trường kiểm thử · Đơn hàng chỉ lưu trên bản sao</div>
    @endif
    <a class="skip-link"  href="#main">Đến nội dung</a>

    @if (! $isAdmin)
        <header class="site-header mp-header">
            <div class="mp-mainbar">
                <div class="wrap mp-mainbar-inner">
                    <a class="brand mp-brand" href="{{ route('home') }}">
                        <x-brand-mark size="44" />
                        <span>Tiệm Thiết Yếu</span>
                    </a>

                    <div class="mp-search-wrap" data-search-suggest data-suggest-url="{{ route('products.suggest') }}" data-home-url="{{ route('home') }}">
                        <form class="mp-search" role="search" method="get" action="{{ route('home') }}#san-pham">
                            <label class="sr-only" for="global-product-search">Tìm kiếm sản phẩm</label>
                            <input
                                id="global-product-search"
                                name="q"
                                type="text"
                                inputmode="search"
                                enterkeyhint="search"
                                value="{{ is_string($headerQuery) ? $headerQuery : '' }}"
                                placeholder="Tìm tên hoặc mã hàng"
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
                                <span>Tìm kiếm</span>
                            </button>
                        </form>
                        <div id="global-search-suggestions" class="mp-suggest-panel" data-suggest-panel role="listbox" aria-label="Gợi ý tìm kiếm" hidden></div>
                    </div>

                    <div class="mp-actions">
                        <button type="button" class="mp-account-btn" popovertarget="header-account" aria-label="Tài khoản">
                            @auth
                                <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim(auth()->user()->name), 0, 1)) }}</span>
                            @else
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                <circle cx="12" cy="7.5" r="4"/>
                                <path d="M4.5 21a7.5 6.5 0 0 1 15 0"/>
                            </svg>
                            @endauth
                            <span>Tài khoản</span>
                            <svg class="mp-account-chevron" width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 5 4 4 4-4"/></svg>
                        </button>
                        <nav id="header-account" class="mp-account-menu" popover aria-label="Tài khoản và tiện ích">
                            @auth
                                <div class="account-profile">
                                    <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim(auth()->user()->name), 0, 1)) }}</span>
                                    <div>
                                        <p class="nav-account">{{ auth()->user()->name }}</p>
                                        <small>{{ auth()->user()->is_owner ? 'Tài khoản quản trị' : 'Tài khoản khách hàng' }}</small>
                                    </div>
                                </div>
                                <a href="{{ route('orders.index') }}" @if(request()->routeIs('orders.index', 'orders.show')) aria-current="page" @endif><svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M5 3h14v18l-3-2-4 2-4-2-3 2zM9 8h6m-6 5h4"/></svg>Đơn mua của tôi</a>
                                @if (auth()->user()->is_owner)
                                    <a href="{{ route('admin') }}"><svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M4 11v10h16V11M2 9l3-6h14l3 6q-2 5-6 1-4 4-8 0-4 4-6-1Zm7 12v-6h6v6"/></svg>Kênh người bán</a>
                                @endif
                                <form method="POST" action="{{ route('logout') }}" class="mp-logout-form">
                                    @csrf
                                    <button type="submit" class="mp-logout-btn"><svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M10 4H4v16h6m-1-8h12m-5-5 5 5-5 5"/></svg>Đăng xuất</button>
                                </form>
                            @else
                                <div class="account-profile">
                                    <div><strong>Tài khoản</strong><small>Đăng nhập để mua hàng và theo dõi đơn.</small></div>
                                </div>
                                <a class="account-signin" href="{{ route('login') }}">Đăng nhập</a>
                                <a class="account-register" href="{{ route('register') }}">Đăng ký</a>
                            @endauth
                        </nav>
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
                                <span class="mp-cart-badge" @if(session('status') === 'Đã thêm sản phẩm vào giỏ.') data-cart-added @endif>{{ $cartCount }}</span>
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
                                            @endphp
                                            <li data-mini-line="{{ $miniItem->id }}">
                                                <a class="mp-mini-cart-item" href="{{ $miniProduct ? route('products.show', $miniProduct) : route('cart') }}">
                                                    <span class="mp-suggest-thumb" aria-hidden="true">
                                                        @if ($miniProduct)
                                                            <img src="{{ asset($miniItem->sku?->photoPath() ?? $miniProduct->photoPath()) }}" alt="" style="width:100%;height:100%;object-fit:cover;position:static">
                                                        @endif
                                                    </span>
                                                    <span class="mp-mini-cart-meta">
                                                        <strong class="mp-mini-cart-name">{{ $miniProduct?->displayName() ?? 'Sản phẩm đã ngừng bán' }}</strong>
                                                        <span class="mp-mini-cart-qty">{{ $miniItem->sku?->label ?: $miniItem->sku?->code }} · × {{ $miniItem->quantity }}</span>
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

    @if (! $isAdmin)
        <footer class="site-footer mp-footer">
            <div class="wrap mp-footer-grid">
                <div>
                    <p class="mp-footer-brand">Tiệm Thiết Yếu</p>
                    <p class="muted">Cửa hàng trực tuyến chuyên đồ dùng thiết yếu hằng ngày: giá niêm yết rõ ràng, gợi ý mua cùng thông minh.</p>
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
                    <h3>Mua hàng</h3>
                    <ul>
                        <li>Chọn quy cách trong trang sản phẩm</li>
                        <li>Kiểm tra phí giao trước khi đặt</li>
                        <li>Theo dõi trạng thái trong Đơn mua</li>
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
    <script defer src="{{ asset('form-loading.js') }}?v={{ filemtime(public_path('form-loading.js')) }}"></script>
</body>
</html>
