<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Tiệm Thiết Yếu</title>
    <link rel="stylesheet" href="{{ asset('shop.css') }}?v={{ filemtime(public_path('shop.css')) }}">
    @stack('scripts')
</head>
<body>
    <a class="skip-link" href="#main">Đến nội dung</a>
    <header class="site-header">
        <div @class(['wrap', 'header-inner', 'wrap-admin' => request()->routeIs('admin', 'admin.*')])>
            <a class="brand" href="{{ route('home') }}">Tiệm Thiết Yếu</a>
            <nav class="nav" aria-label="Điều hướng chính">
                <a href="{{ route('home') }}#san-pham">Sản phẩm</a>
                <a href="{{ route('cart') }}">Giỏ hàng ({{ auth()->user()?->cartItems()->sum('quantity') ?? 0 }})</a>
                @auth
                    <a href="{{ route('orders.index') }}" @if(request()->routeIs('orders.index')) aria-current="page" @endif>Đơn mua</a>
                    @if (auth()->user()->is_owner)
                        <a href="{{ route('admin') }}" @if(request()->routeIs('admin', 'admin.*')) aria-current="page" @endif>Quản trị</a>
                    @endif
                    <p class="nav-account">{{ auth()->user()->name }}</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="button button-outline" type="submit">Đăng xuất</button>
                    </form>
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

    <footer class="site-footer">
        <div @class(['wrap', 'wrap-admin' => request()->routeIs('admin', 'admin.*')])>Tiệm Thiết Yếu · Cửa hàng demo</div>
    </footer>
</body>
</html>
