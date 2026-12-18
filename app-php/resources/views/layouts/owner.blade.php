<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Tiệm Thiết Yếu</title>
    <link rel="stylesheet" href="{{ asset('shop.css') }}?v={{ filemtime(public_path('shop.css')) }}">
    @php $theme = request()->routeIs('admin', 'admin.*') ? 'admin-theme.css' : 'store-theme.css'; @endphp
    <link rel="stylesheet" href="{{ asset($theme) }}?v={{ filemtime(public_path($theme)) }}">
    <link rel="stylesheet" href="{{ asset('pages.css') }}?v={{ filemtime(public_path('pages.css')) }}">
    @stack('scripts')
</head>
<body>
    <a class="skip-link" href="#main">Đến nội dung</a>
    <header class="site-header">
        <div @class(['wrap', 'header-inner', 'wrap-admin' => request()->routeIs('admin', 'admin.*')])>
            <a class="brand" href="{{ route('home') }}">
                <svg width="38" height="38" viewBox="0 0 40 40" fill="none" stroke="#172f75" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 16h28v19H6z" fill="#dceaff"/>
                    <path d="M12 35V23h9v12m4-12h5v6h-5z" fill="white"/>
                    <path d="M3 15 8 5h24l5 10v2a4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0A4.25 4.25 0 0 1 3 17z" fill="#ffdf79"/>
                    <path d="M11.5 17 14 5h6v12a4.25 4.25 0 0 1-8.5 0Zm17 0L26 5h6l5 10v2a4.25 4.25 0 0 1-8.5 0Z" fill="#5680ed"/>
                </svg>
                Tiệm Thiết Yếu
            </a>
            <nav class="nav" aria-label="Điều hướng chính">
                <a href="{{ route('home') }}#san-pham">Sản phẩm</a>
                <a href="{{ route('cart') }}" @if(request()->routeIs('cart')) aria-current="page" @endif>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M2 3h3l3 13h11l3-10H6"/><circle cx="9" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/>
                    </svg>
                    Giỏ hàng ({{ auth()->user()?->cartItems()->sum('quantity') ?? 0 }})</a>
                @auth
                    <a href="{{ route('orders.index') }}" @if(request()->routeIs('orders.index', 'orders.show')) aria-current="page" @endif>Đơn mua</a>
                    @if (auth()->user()->is_owner)
                        <a href="{{ route('admin') }}" @if(request()->routeIs('admin', 'admin.*')) aria-current="page" @endif>Quản trị</a>
                    @endif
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
                @else
                    <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>Đăng nhập</a>
                    <a class="button" href="{{ route('register') }}" @if(request()->routeIs('register')) aria-current="page" @endif>Đăng ký</a>
                @endauth
            </nav>
        </div>
    </header>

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

    <footer class="site-footer">
        <div @class(['wrap', 'wrap-admin' => request()->routeIs('admin', 'admin.*')])>Tiệm Thiết Yếu · Cửa hàng demo</div>
    </footer>
</body>
</html>
