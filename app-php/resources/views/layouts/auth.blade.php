<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $pageTitle = trim($__env->yieldContent('title'));
        $fullTitle = $pageTitle !== '' ? $pageTitle.' · Tiệm Thiết Yếu' : 'Tài khoản · Tiệm Thiết Yếu';
    @endphp
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="@yield('meta_description', 'Đăng nhập hoặc tạo tài khoản Tiệm Thiết Yếu để lưu giỏ hàng, đặt đơn nhanh và theo dõi đơn mua.')">
    <meta name="theme-color" content="#047857">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('tokens.css') }}?v={{ filemtime(public_path('tokens.css')) }}">
    <link rel="stylesheet" href="{{ asset('shop.css') }}?v={{ filemtime(public_path('shop.css')) }}">
    <link rel="stylesheet" href="{{ asset('auth.css') }}?v={{ filemtime(public_path('auth.css')) }}">
    @stack('scripts')
</head>
<body class="auth-page">
    <a class="skip-link" href="#main">Đến nội dung</a>

    @if (! request()->routeIs('login', 'register') && (session('error') || $errors->any()))
        @php
            $formError = session('error') ?: $errors->first('mail') ?: $errors->first('token');
        @endphp
        <x-toast :message="$formError ?: 'Vui lòng kiểm tra các trường được báo lỗi.'" error />
    @elseif (session('status'))
        <x-toast :message="session('status')" />
    @endif

    <main id="main" class="auth-viewport" tabindex="-1">
        <div class="auth-shell">
            <aside class="auth-aside" aria-label="Giới thiệu Tiệm Thiết Yếu">
                <div class="auth-aside-top">
                    <a class="auth-brand" href="{{ route('home') }}">
                        <svg width="36" height="36" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 16h28v19H6z" fill="var(--color-tint-strong)"/>
                            <path d="M12 35V23h9v12m4-12h5v6h-5z" fill="var(--color-surface)"/>
                            <path d="M3 15 8 5h24l5 10v2a4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0A4.25 4.25 0 0 1 3 17z" fill="var(--color-accent-soft)"/>
                            <path d="M11.5 17 14 5h6v12a4.25 4.25 0 0 1-8.5 0Zm17 0L26 5h6l5 10v2a4.25 4.25 0 0 1-8.5 0Z" fill="var(--color-primary)"/>
                        </svg>
                        <span>Tiệm Thiết Yếu</span>
                    </a>
                    <a class="auth-back-link" href="{{ route('home') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5m6-6-6 6 6 6"/>
                        </svg>
                        Về cửa hàng
                    </a>
                </div>

                <div class="auth-aside-copy">
                    <p class="auth-eyebrow">Mua sắm hàng ngày gọn nhẹ</p>
                    <h2>Mọi món đồ thiết yếu, chỉ một chạm là tới.</h2>
                    <ul class="auth-highlights">
                        <li>Lưu giỏ hàng đồng bộ và đặt đơn nhanh chóng</li>
                        <li>Theo dõi trạng thái và lịch sử đơn mua rõ ràng</li>
                        <li>Gợi ý sản phẩm thường mua cùng tiện lợi</li>
                    </ul>
                </div>

                <img class="auth-illustration" src="{{ asset('images/basket.svg') }}" width="320" height="242" alt="">
            </aside>

            <section class="auth-main">
                <div class="auth-mobile-bar">
                    <a class="auth-brand" href="{{ route('home') }}">
                        <svg width="30" height="30" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 16h28v19H6z" fill="var(--color-tint-strong)"/>
                            <path d="M12 35V23h9v12m4-12h5v6h-5z" fill="var(--color-surface)"/>
                            <path d="M3 15 8 5h24l5 10v2a4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0A4.25 4.25 0 0 1 3 17z" fill="var(--color-accent-soft)"/>
                            <path d="M11.5 17 14 5h6v12a4.25 4.25 0 0 1-8.5 0Zm17 0L26 5h6l5 10v2a4.25 4.25 0 0 1-8.5 0Z" fill="var(--color-primary)"/>
                        </svg>
                        <span>Tiệm Thiết Yếu</span>
                    </a>
                    <a class="auth-back-link" href="{{ route('home') }}">Về cửa hàng</a>
                </div>

                <div class="auth-card">
                    @yield('content')
                </div>
            </section>
        </div>
    </main>
</body>
</html>
