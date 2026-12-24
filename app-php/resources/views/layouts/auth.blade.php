<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $pageTitle = trim($__env->yieldContent('title'));
        $fullTitle = $pageTitle !== '' ? $pageTitle.' · CCTV' : 'Tài khoản · CCTV';
    @endphp
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="@yield('meta_description', 'Đăng nhập hoặc tạo tài khoản CCTV để lưu giỏ hàng, đặt đơn nhanh và theo dõi đơn mua.')">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600&display=swap">
    <link rel="stylesheet" href="{{ asset('tokens.css') }}?v={{ filemtime(public_path('tokens.css')) }}">
    <link rel="stylesheet" href="{{ asset('shop.css') }}?v={{ filemtime(public_path('shop.css')) }}">
    <link rel="stylesheet" href="{{ asset('auth.css') }}?v={{ filemtime(public_path('auth.css')) }}">
    <link rel="stylesheet" href="{{ asset('motion.css') }}?v={{ filemtime(public_path('motion.css')) }}">
    <script defer src="{{ asset('motion.js') }}?v={{ filemtime(public_path('motion.js')) }}"></script>
    <script defer src="{{ asset('form-loading.js') }}?v={{ filemtime(public_path('form-loading.js')) }}"></script>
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
        <header class="auth-header">
            <a class="auth-brand" href="{{ route('home') }}">
                <span class="auth-brand-mark">
                    <x-brand-mark size="32" />
                </span>
                CCTV
            </a>
            <a class="auth-back-link" href="{{ route('home') }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5m7-7-7 7 7 7"/>
                </svg>
                Về cửa hàng
            </a>
        </header>

        <div class="auth-shell">
            <aside class="auth-aside" aria-labelledby="auth-aside-title">
                <div class="auth-aside-copy">
                    <h2 id="auth-aside-title">Món quen mỗi ngày,<br><span>gói gọn trong giỏ.</span></h2>
                    <p>Lưu giỏ hàng, đặt mua và theo dõi đơn hàng từ một tài khoản.</p>
                </div>

                <svg class="auth-illustration" viewBox="0 0 570 380" fill="none" aria-hidden="true">
                    <circle cx="291" cy="178" r="144" fill="var(--color-accent-soft)"/>
                    <g stroke="var(--color-tint-strong)" opacity=".25">
                        <circle cx="291" cy="178" r="171"/>
                        <circle cx="291" cy="178" r="143"/>
                        <path d="M57 295h456M96 323h380M159 351h248"/>
                    </g>
                    <ellipse cx="296" cy="320" rx="191" ry="19" fill="var(--color-ink)" opacity=".35"/>
                    <path d="M113 191h333l-30 116a22 22 0 0 1-21 16H165a22 22 0 0 1-21-16l-31-116Z" fill="var(--color-accent-ink)"/>
                    <g transform="rotate(-14 190 150)" stroke="var(--color-primary-deep)" stroke-width="3" stroke-linejoin="round">
                        <path d="M152 83h81l11 135h-103l11-135Z" fill="var(--color-tint-strong)"/>
                        <path d="M153 83l15-24h49l16 24H153Z" fill="var(--color-tint)"/>
                        <path d="M168 59V48h49v11m-76 143h103"/>
                        <path d="M182 156c0-13 12-25 12-25s12 12 12 25a12 12 0 0 1-24 0Z" fill="var(--color-primary)"/>
                    </g>
                    <g transform="rotate(14 373 145)" stroke="var(--color-primary-deep)" stroke-width="3" stroke-linejoin="round">
                        <path d="M351 91h39v33l20 25v79h-79v-79l20-25V91Z" fill="var(--color-tint-border)"/>
                        <rect x="346" y="76" width="49" height="20" rx="5" fill="var(--color-accent-soft)"/>
                        <path d="M331 163h79v45h-79z" fill="var(--color-tint)"/>
                        <path d="M357 187h27m-20 8h13" stroke-linecap="round"/>
                    </g>
                    <g stroke="var(--color-primary-deep)" stroke-width="3">
                        <path d="M268 152c-12-22-9-43 0-60 22 12 30 31 24 56-3-26 12-50 35-64 8 27-2 57-30 72" fill="var(--color-tint-border)"/>
                        <path d="M277 159c-15-10-29-11-43-4 4 14 18 23 43 24" fill="var(--color-primary)"/>
                        <path d="M293 159c20-11 37-8 49 1-7 14-24 21-47 18" fill="var(--color-primary)"/>
                        <path d="M302 159c16 7 17 23 8 39l-21 37a9 9 0 0 1-17-5l5-43c2-18 11-33 25-28Z" fill="var(--color-accent)"/>
                    </g>
                    <path d="M133 198h333l-30 108a22 22 0 0 1-21 17H185a22 22 0 0 1-21-17l-31-108Z" fill="var(--color-accent)" stroke="var(--color-accent-ink)" stroke-width="3"/>
                    <rect x="122" y="188" width="353" height="29" rx="10" fill="var(--color-accent-hover)" stroke="var(--color-accent-ink)" stroke-width="3"/>
                    <path d="m178 236 16 62m28-40 8 40m32-40 3 40m41-40-3 40m44-40-8 40m44-40-12 40m46-62-17 62" stroke="var(--color-accent-ink)" stroke-linecap="round" stroke-width="5" opacity=".5"/>
                    <path d="M207 195l27 40a15 15 0 0 0 12 6h108a15 15 0 0 0 12-6l28-40" stroke="var(--color-accent-ink)" stroke-width="11" stroke-linecap="round"/>
                    <g stroke="var(--color-accent-hover)" stroke-width="2.5" stroke-linecap="round">
                        <path d="M91 121v18m-9-9h18m355-64v24m-12-12h24m25 75v14m-7-7h14"/>
                        <circle cx="115" cy="78" r="4"/>
                        <circle cx="475" cy="119" r="4"/>
                    </g>
                </svg>
            </aside>

            <section class="auth-main" aria-labelledby="auth-heading">
                <div class="auth-panel">
                    <span class="auth-form-mark" aria-hidden="true">
                        <svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            @yield('form_icon')
                        </svg>
                    </span>
                    @yield('content')
                </div>
            </section>
        </div>
    </main>
</body>
</html>
