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
            ? auth()->user()->cartItems()->with(['product','sku.product'])->latest('id')->when(request()->routeIs('cart'), fn ($query) => $query->limit(5))->get()
            : collect();
        $cartCount = $isAdmin
            ? (auth()->user()?->cartItems()->sum('quantity') ?? 0)
            : (request()->routeIs('cart') ? $totalQty : (int) $miniCartItems->sum('quantity'));
        $miniCartTotal = request()->routeIs('cart') ? $total / 100 : (float) $miniCartItems->sum(fn ($item) => $item->lineTotal());
        $wishlistCount = (! $isAdmin && auth()->check())
            ? (request()->routeIs('home', 'products.show')
                ? count(auth()->user()->wishlistIdMap())
                : auth()->user()->wishlists()->count())
            : 0;
        $unreadNotificationCount = (! $isAdmin && auth()->check())
            ? auth()->user()->userNotifications()->whereNull('read_at')->count()
            : 0;
        $headerNotifications = (! $isAdmin && auth()->check())
            ? auth()->user()->userNotifications()->orderByDesc('id')->limit(5)->get()
            : collect();
        $headerQuery = request()->query('q', '');
    @endphp
    <link rel="stylesheet" href="{{ asset($theme) }}?v={{ filemtime(public_path($theme)) }}">
    <link rel="stylesheet" href="{{ asset('pages.css') }}?v={{ filemtime(public_path('pages.css')) }}">
    @if (! $isAdmin)
        <link rel="stylesheet" href="{{ asset('wishlist.css') }}?v={{ filemtime(public_path('wishlist.css')) }}">
        <link rel="stylesheet" href="{{ asset('notifications.css') }}?v={{ filemtime(public_path('notifications.css')) }}">
        <link rel="stylesheet" href="{{ asset('chatbot.css') }}?v={{ filemtime(public_path('chatbot.css')) }}">
    @endif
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
                            <span>{{ auth()->check() ? auth()->user()->name : 'Tài khoản' }}</span>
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
                                <a href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif><svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 6 0 0 1 14 0"/></svg>Tài khoản của tôi</a>
                                <a href="{{ route('orders.index') }}" @if(request()->routeIs('orders.index', 'orders.show')) aria-current="page" @endif><svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M5 3h14v18l-3-2-4 2-4-2-3 2zM9 8h6m-6 5h4"/></svg>Đơn hàng của tôi</a>
                                <a href="{{ route('notifications.index') }}" @if(request()->routeIs('notifications.*')) aria-current="page" @endif><svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>Thông báo @if($unreadNotificationCount > 0)<span class="mp-account-badge">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>@endif</a>
                                <a href="{{ route('addresses.index') }}" @if(request()->routeIs('addresses.*')) aria-current="page" @endif><svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M12 21s-7-5.7-7-11a7 7 0 1 1 14 0c0 5.3-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>Sổ địa chỉ</a>
                                @if (auth()->user()->is_owner)
                                    <a href="{{ route('admin') }}"><svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M4 11v10h16V11M2 9l3-6h14l3 6q-2 5-6 1-4 4-8 0-4 4-6-1Zm7 12v-6h6v6"/></svg>Trang quản trị</a>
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
                        @auth
                            <button
                                type="button"
                                class="mp-notify-btn @if(request()->routeIs('notifications.*')) is-active @endif"
                                popovertarget="header-notifications"
                                aria-label="Thông báo đơn hàng ({{ $unreadNotificationCount }} chưa đọc)"
                            >
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                                </svg>
                                @if ($unreadNotificationCount > 0)
                                    <span class="mp-notify-badge" data-notify-badge>{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                                @endif
                            </button>
                            <div id="header-notifications" class="mp-notify-popover" popover aria-label="Thông báo gần đây">
                                <div class="mp-notify-pop-head">
                                    <strong>Thông báo</strong>
                                    @if ($unreadNotificationCount > 0)
                                        <form method="post" action="{{ route('notifications.read_all') }}">
                                            @csrf
                                            <button type="submit" class="mp-notify-pop-readall">Đọc tất cả</button>
                                        </form>
                                    @endif
                                </div>
                                @if ($headerNotifications->isEmpty())
                                    <div class="mp-notify-pop-empty">Chưa có thông báo đơn hàng nào.</div>
                                @else
                                    <ul class="mp-notify-pop-list">
                                        @foreach ($headerNotifications as $notifyItem)
                                            @php
                                                $notifyUnread = $notifyItem->isUnread();
                                                $notifyUrl = $notifyItem->safeActionUrl();
                                            @endphp
                                            <li class="mp-notify-pop-item">
                                                @if ($notifyUnread && $notifyUrl !== null)
                                                    <form method="post" action="{{ route('notifications.read', $notifyItem->id) }}">
                                                        @csrf
                                                        <input type="hidden" name="open" value="1">
                                                        <button type="submit" class="mp-notify-pop-link is-unread">
                                                            <span class="mp-notify-dot" aria-hidden="true"></span>
                                                            <span class="mp-notify-pop-copy">
                                                                <span class="mp-notify-pop-title">{{ $notifyItem->title }}</span>
                                                                <span class="mp-notify-pop-body">{{ $notifyItem->body }}</span>
                                                                <span class="mp-notify-pop-time">{{ $notifyItem->formattedCreatedAt() }}</span>
                                                            </span>
                                                        </button>
                                                    </form>
                                                @elseif ($notifyUrl !== null)
                                                    <a href="{{ $notifyUrl }}" class="mp-notify-pop-link">
                                                        <span class="mp-notify-dot" aria-hidden="true"></span>
                                                        <span class="mp-notify-pop-copy">
                                                            <span class="mp-notify-pop-title">{{ $notifyItem->title }}</span>
                                                            <span class="mp-notify-pop-body">{{ $notifyItem->body }}</span>
                                                            <span class="mp-notify-pop-time">{{ $notifyItem->formattedCreatedAt() }}</span>
                                                        </span>
                                                    </a>
                                                @else
                                                    <div class="mp-notify-pop-link @if($notifyUnread) is-unread @endif">
                                                        <span class="mp-notify-dot" aria-hidden="true"></span>
                                                        <span class="mp-notify-pop-copy">
                                                            <span class="mp-notify-pop-title">{{ $notifyItem->title }}</span>
                                                            <span class="mp-notify-pop-body">{{ $notifyItem->body }}</span>
                                                            <span class="mp-notify-pop-time">{{ $notifyItem->formattedCreatedAt() }}</span>
                                                        </span>
                                                    </div>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                                <div class="mp-notify-pop-foot">
                                    <a href="{{ route('notifications.index') }}" class="mp-notify-pop-all">Xem tất cả thông báo</a>
                                </div>
                            </div>
                        @endauth
                        @auth
                            <a
                                href="{{ route('wishlist.index') }}"
                                class="mp-wishlist-link @if(request()->routeIs('wishlist.index')) is-active @endif"
                                data-wishlist-header-link
                                @if(request()->routeIs('wishlist.index')) aria-current="page" @endif
                                aria-label="Sản phẩm yêu thích ({{ $wishlistCount }} sản phẩm)"
                            >
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20.5 4.9 13.8a4.9 4.9 0 0 1 6.9-7l.2.2.2-.2a4.9 4.9 0 0 1 6.9 7Z"/>
                                </svg>
                                <span class="mp-wishlist-label">Yêu thích</span>
                                <span class="mp-wishlist-badge" data-wishlist-badge>{{ $wishlistCount }}</span>
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="mp-wishlist-link"
                                aria-label="Đăng nhập để xem sản phẩm yêu thích"
                            >
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20.5 4.9 13.8a4.9 4.9 0 0 1 6.9-7l.2.2.2-.2a4.9 4.9 0 0 1 6.9 7Z"/>
                                </svg>
                                <span class="mp-wishlist-label">Yêu thích</span>
                            </a>
                        @endauth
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
                                @include('components.mini-cart-contents')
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

    @if (request()->routeIs('admin', 'admin.products.index', 'admin.categories.index', 'admin.skus.index', 'admin.invoices.index'))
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
                            <li><a href="{{ route('wishlist.index') }}">Sản phẩm yêu thích</a></li>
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
        <x-chatbot-widget />
        <script defer src="{{ asset('search-suggest.js') }}?v={{ filemtime(public_path('search-suggest.js')) }}"></script>
        <script defer src="{{ asset('mini-cart.js') }}?v={{ filemtime(public_path('mini-cart.js')) }}"></script>
        <script defer src="{{ asset('wishlist.js') }}?v={{ filemtime(public_path('wishlist.js')) }}"></script>
        <script defer src="{{ asset('chatbot.js') }}?v={{ filemtime(public_path('chatbot.js')) }}"></script>
    @endif
    <script defer src="{{ asset('form-loading.js') }}?v={{ filemtime(public_path('form-loading.js')) }}"></script>
</body>
</html>
