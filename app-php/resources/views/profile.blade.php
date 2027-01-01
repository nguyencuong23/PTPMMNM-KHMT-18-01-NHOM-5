@extends('layouts.owner')

@section('title', 'Tài khoản của tôi')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('profile.css') }}?v={{ filemtime(public_path('profile.css')) }}">
    <script defer src="{{ asset('profile.js') }}?v={{ filemtime(public_path('profile.js')) }}"></script>
@endpush

@section('content')
@php
    $previous = static function (string $field, string $fallback = ''): string {
        $input = old($field, $fallback);

        return is_scalar($input) ? (string) $input : $fallback;
    };
    $activeTab = $activeTab ?? 'overview';
    $memberSince = $user->created_at?->timezone('Asia/Ho_Chi_Minh')->format('m/Y') ?? '';
    $avatarChar = mb_strtoupper(mb_substr(trim($user->name), 0, 1));
    $tierScale = round(max(0, min(100, (int) $loyalty['progress_percent'])) / 100, 3);
    $spend = (float) $loyalty['completed_spend'];
    $milestones = [
        [
            'key' => 'member',
            'label' => 'Hạng Thành viên',
            'threshold' => 'Từ 0 VNĐ',
            'reached' => true,
            'current' => $loyalty['tier_key'] === 'member',
        ],
        [
            'key' => 'silver',
            'label' => 'Hạng Bạc',
            'threshold' => 'Từ 500.000 VNĐ',
            'reached' => $spend >= \App\Services\LoyaltyService::SILVER_THRESHOLD,
            'current' => $loyalty['tier_key'] === 'silver',
        ],
        [
            'key' => 'gold',
            'label' => 'Hạng Vàng',
            'threshold' => 'Từ 2.000.000 VNĐ',
            'reached' => $spend >= \App\Services\LoyaltyService::GOLD_THRESHOLD,
            'current' => $loyalty['tier_key'] === 'gold',
        ],
    ];
@endphp

<section class="wrap profile-page" aria-labelledby="profile-heading">
    <nav class="mp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Tài khoản của tôi</span>
    </nav>

    <header class="profile-hero">
        <svg class="profile-hero-art" viewBox="0 0 280 180" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="215" cy="90" r="68" stroke-opacity="0.16" />
            <circle cx="215" cy="90" r="46" stroke-opacity="0.14" stroke-dasharray="6 8" />
            <path d="M180 108c16-30 46-44 74-42-4 28-24 54-56 58-8 1-14-6-18-16Z" stroke-opacity="0.22" />
            <path d="M186 105c18-12 36-22 56-30" stroke-opacity="0.2" />
            <path d="M116 42l4 10 10 4-10 4-4 10-4-10-10-4 10-4 4-10Z" stroke-opacity="0.2" />
            <circle cx="70" cy="144" r="18" stroke-opacity="0.1" />
        </svg>

        <div class="profile-hero-identity">
            <span class="profile-avatar" aria-hidden="true">{{ $avatarChar }}</span>
            <div class="profile-hero-copy">
                <span class="profile-tier-badge is-{{ $loyalty['tier_key'] }}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m12 2.5 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.3l-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9Z" />
                    </svg>
                    <span>{{ $loyalty['tier_label'] }}</span>
                </span>
                <h1 id="profile-heading">{{ $user->name }}</h1>
                <p class="profile-hero-meta">
                    <span>{{ $user->is_owner ? 'Tài khoản quản trị' : 'Tài khoản khách hàng' }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ '@'.$user->username }}</span>
                    @if ($memberSince !== '')
                        <span aria-hidden="true">·</span>
                        <span>Tham gia {{ $memberSince }}</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="profile-loyalty-card" aria-label="Tóm tắt điểm thưởng và hạng thành viên">
            <div class="profile-loyalty-top">
                <div class="profile-loyalty-score">
                    <span class="profile-loyalty-caption">Điểm thưởng khả dụng</span>
                    <strong class="profile-loyalty-points">{{ number_format($loyalty['balance'], 0, ',', '.') }} <span>điểm</span></strong>
                </div>
                <a class="profile-loyalty-link" href="{{ route('profile.edit', ['tab' => 'points']) }}" data-profile-tab-trigger="points">
                    Xem chi tiết
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14m-6-6 6 6-6 6" />
                    </svg>
                </a>
            </div>
            <div class="profile-tier-track" role="progressbar" aria-label="Tiến độ lên hạng thành viên" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $loyalty['progress_percent'] }}">
                <div class="profile-tier-fill is-{{ $loyalty['tier_key'] }}" style="transform: scaleX({{ $tierScale }})"></div>
            </div>
            <p class="profile-tier-note">
                @if ($loyalty['next_tier_label'])
                    Còn <strong>{{ number_format($loyalty['remaining_to_next'], 0, ',', '.') }} VNĐ</strong> chi tiêu hoàn tất để lên {{ $loyalty['next_tier_label'] }}.
                @else
                    Bạn đang ở hạng thành viên cao nhất của Tiệm Thiết Yếu.
                @endif
            </p>
        </div>
    </header>

    <div class="profile-hub">
        <aside class="profile-sidebar">
            <nav class="profile-tab-nav" aria-label="Thiết lập tài khoản">
                <p class="profile-nav-heading">Thiết lập tài khoản</p>
                <a
                    class="profile-nav-item @if($activeTab === 'overview') is-active @endif"
                    href="{{ route('profile.edit', ['tab' => 'overview']) }}"
                    data-profile-tab="overview"
                    @if($activeTab === 'overview') aria-current="page" @endif
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4" />
                        <path d="M4.5 20a7.5 6.5 0 0 1 15 0" />
                    </svg>
                    <span>Hồ sơ của tôi</span>
                </a>
                <a
                    class="profile-nav-item @if($activeTab === 'points') is-active @endif"
                    href="{{ route('profile.edit', ['tab' => 'points']) }}"
                    data-profile-tab="points"
                    @if($activeTab === 'points') aria-current="page" @endif
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9Z" />
                    </svg>
                    <span>Điểm thưởng &amp; Hạng</span>
                    <span class="profile-nav-count">{{ number_format($loyalty['balance'], 0, ',', '.') }}</span>
                </a>
                <a
                    class="profile-nav-item @if($activeTab === 'password') is-active @endif"
                    href="{{ route('profile.edit', ['tab' => 'password']) }}"
                    data-profile-tab="password"
                    @if($activeTab === 'password') aria-current="page" @endif
                >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="11" width="16" height="10" rx="2" />
                        <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                    </svg>
                    <span>Đổi mật khẩu</span>
                </a>
            </nav>

            <div class="profile-nav-divider" aria-hidden="true"></div>

            <nav class="profile-quick-nav" aria-label="Tiện ích mua sắm">
                <p class="profile-nav-heading">Mua sắm</p>
                <a class="profile-nav-item" href="{{ route('orders.index') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 3h14v18l-3-2-4 2-4-2-3 2zM9 8h6m-6 5h4" />
                    </svg>
                    <span>Đơn hàng của tôi</span>
                    <span class="profile-nav-count">{{ $stats['orders'] }}</span>
                </a>
                <a class="profile-nav-item" href="{{ route('notifications.index') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                        <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                    </svg>
                    <span>Thông báo đơn hàng</span>
                    <span class="profile-nav-count">{{ $stats['unread_notifications'] }}</span>
                </a>
                <a class="profile-nav-item" href="{{ route('wishlist.index') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20.5 4.9 13.8a4.9 4.9 0 0 1 6.9-7l.2.2.2-.2a4.9 4.9 0 0 1 6.9 7Z" />
                    </svg>
                    <span>Sản phẩm yêu thích</span>
                    <span class="profile-nav-count">{{ $stats['wishlist'] }}</span>
                </a>
                <a class="profile-nav-item" href="{{ route('addresses.index') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 21s-7-5.7-7-11a7 7 0 1 1 14 0c0 5.3-7 11-7 11Z" />
                        <circle cx="12" cy="10" r="2.5" />
                    </svg>
                    <span>Sổ địa chỉ</span>
                    <span class="profile-nav-count">{{ $stats['addresses'] }}</span>
                </a>
            </nav>
        </aside>

        <div class="profile-main">
            <section
                id="profile-panel-overview"
                class="profile-panel"
                aria-labelledby="profile-info-heading"
                data-profile-panel="overview"
                @if ($activeTab !== 'overview') hidden @endif
            >
                <div class="profile-panel-head">
                    <h2 id="profile-info-heading">Thông tin tài khoản</h2>
                    <p>Cập nhật họ tên, tên đăng nhập hoặc email liên hệ dùng để nhận thông tin đơn hàng.</p>
                </div>

                <form class="profile-form" method="post" action="{{ route('profile.update') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="profile-field">
                        <label for="profile-name">Họ và tên</label>
                        <input
                            id="profile-name"
                            name="name"
                            type="text"
                            maxlength="255"
                            autocomplete="name"
                            value="{{ $previous('name', $user->name) }}"
                            @error('name') aria-invalid="true" aria-describedby="profile-name-error" @enderror
                            required
                        >
                        @error('name')
                            <p class="profile-error" id="profile-name-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="profile-field">
                        <label for="profile-username">Tên đăng nhập</label>
                        <input
                            id="profile-username"
                            name="username"
                            type="text"
                            maxlength="32"
                            autocomplete="username"
                            value="{{ $previous('username', $user->username) }}"
                            aria-describedby="{{ trim('profile-username-hint '.($errors->has('username') ? 'profile-username-error' : '')) }}"
                            @error('username') aria-invalid="true" @enderror
                            required
                        >
                        <small class="profile-hint" id="profile-username-hint">3–32 ký tự gồm chữ cái, số, dấu gạch dưới hoặc gạch ngang.</small>
                        @error('username')
                            <p class="profile-error" id="profile-username-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="profile-field">
                        <label for="profile-email">Email</label>
                        <input
                            id="profile-email"
                            name="email"
                            type="email"
                            maxlength="255"
                            autocomplete="email"
                            value="{{ $previous('email', $user->email) }}"
                            @error('email') aria-invalid="true" aria-describedby="profile-email-error" @enderror
                            required
                        >
                        @error('email')
                            <p class="profile-error" id="profile-email-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="profile-form-actions">
                        <button class="button profile-submit" type="submit">Lưu thông tin</button>
                    </div>
                </form>
            </section>

            <section
                id="profile-panel-points"
                class="profile-panel"
                aria-labelledby="profile-points-heading"
                data-profile-panel="points"
                @if ($activeTab !== 'points') hidden @endif
            >
                <div class="profile-panel-head">
                    <h2 id="profile-points-heading">Điểm thưởng &amp; Hạng thành viên</h2>
                    <p>Mỗi 10.000 VNĐ trên đơn hàng hoàn tất và đã thanh toán tích lũy 1 điểm thưởng.</p>
                </div>

                <div class="profile-kpi-grid">
                    <div class="profile-kpi-card">
                        <span class="profile-kpi-label">Điểm khả dụng</span>
                        <strong class="profile-kpi-value">{{ number_format($loyalty['balance'], 0, ',', '.') }}</strong>
                        <small class="profile-kpi-sub">Tổng tích lũy: {{ number_format($loyalty['total_earned'], 0, ',', '.') }} điểm</small>
                    </div>
                    <div class="profile-kpi-card">
                        <span class="profile-kpi-label">Tổng chi tiêu hoàn tất</span>
                        <strong class="profile-kpi-value">{{ number_format($loyalty['completed_spend'], 0, ',', '.') }} đ</strong>
                        <small class="profile-kpi-sub">Xét hạng thành viên tự động</small>
                    </div>
                    <div class="profile-kpi-card">
                        <span class="profile-kpi-label">Đơn hàng tích điểm</span>
                        <strong class="profile-kpi-value">{{ number_format($loyalty['completed_orders'], 0, ',', '.') }}</strong>
                        <small class="profile-kpi-sub">Trạng thái Hoàn tất &amp; Đã thanh toán</small>
                    </div>
                </div>

                <div class="profile-milestones" aria-label="Các mốc hạng thành viên">
                    @foreach ($milestones as $step)
                        <div class="profile-milestone @if($step['reached']) is-reached @endif @if($step['current']) is-current @endif">
                            <span class="profile-milestone-dot" aria-hidden="true">
                                @if ($step['reached'])
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m5 12 5 5L20 7" />
                                    </svg>
                                @endif
                            </span>
                            <div>
                                <strong>{{ $step['label'] }}</strong>
                                <small>{{ $step['threshold'] }}</small>
                            </div>
                            @if ($step['current'])
                                <span class="profile-milestone-tag">Hiện tại</span>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="profile-points-history">
                    <h3>Lịch sử biến động điểm</h3>

                    @if ($transactions->isEmpty())
                        <div class="profile-empty">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9Z" />
                            </svg>
                            <p>Chưa có giao dịch điểm thưởng nào.</p>
                            <small>Khi đơn hàng của bạn hoàn tất và đã thanh toán, điểm sẽ được cộng tự động tại đây.</small>
                            <a class="button button-outline" href="{{ route('home') }}#san-pham">Khám phá sản phẩm</a>
                        </div>
                    @else
                        <ul class="profile-points-list">
                            @foreach ($transactions as $tx)
                                <li class="profile-point-row">
                                    <div class="profile-point-info">
                                        <p class="profile-point-note">{{ $tx->note }}</p>
                                        <p class="profile-point-meta">
                                            <span>{{ $tx->formattedCreatedAt() }}</span>
                                            @if ($tx->order)
                                                <span aria-hidden="true">·</span>
                                                <a href="{{ route('orders.show', $tx->order->order_code) }}">Xem đơn {{ $tx->order->order_code }}</a>
                                            @endif
                                        </p>
                                    </div>
                                    <span class="profile-point-delta @if($tx->points >= 0) is-positive @else is-negative @endif">
                                        {{ $tx->points >= 0 ? '+'.number_format($tx->points, 0, ',', '.') : number_format($tx->points, 0, ',', '.') }} điểm
                                    </span>
                                </li>
                            @endforeach
                        </ul>

                        <x-pagination :paginator="$transactions" label="Phân trang lịch sử điểm" unit="giao dịch" />
                    @endif
                </div>
            </section>

            <section
                id="profile-panel-password"
                class="profile-panel"
                aria-labelledby="profile-password-heading"
                data-profile-panel="password"
                @if ($activeTab !== 'password') hidden @endif
            >
                <div class="profile-panel-head">
                    <h2 id="profile-password-heading">Đổi mật khẩu</h2>
                    <p>Chọn mật khẩu tối thiểu 8 ký tự và khác mật khẩu hiện tại để bảo vệ tài khoản của bạn.</p>
                </div>

                <form class="profile-form" method="post" action="{{ route('profile.password') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="profile-field">
                        <label for="current_password">Mật khẩu hiện tại</label>
                        <div class="profile-pw-wrap">
                            <input
                                id="current_password"
                                name="current_password"
                                type="password"
                                autocomplete="current-password"
                                @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror
                                required
                            >
                            <button type="button" class="profile-pw-toggle" data-pw-toggle aria-label="Hiện mật khẩu" aria-pressed="false">
                                <svg class="pw-icon-show" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg class="pw-icon-hide" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3l18 18" />
                                    <path d="M10.6 10.6A2 2 0 0 0 13.4 13.4" />
                                    <path d="M9.9 5.2A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17.7 17.7 0 0 1-4.1 5" />
                                    <path d="M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.6 0 3.1-.4 4.4-1.1" />
                                </svg>
                            </button>
                        </div>
                        @error('current_password')
                            <p class="profile-error" id="current-password-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="profile-field">
                        <label for="new_password">Mật khẩu mới</label>
                        <div class="profile-pw-wrap">
                            <input
                                id="new_password"
                                name="password"
                                type="password"
                                autocomplete="new-password"
                                aria-describedby="{{ trim('new-password-hint '.($errors->has('password') ? 'new-password-error' : '')) }}"
                                @error('password') aria-invalid="true" @enderror
                                required
                            >
                            <button type="button" class="profile-pw-toggle" data-pw-toggle aria-label="Hiện mật khẩu" aria-pressed="false">
                                <svg class="pw-icon-show" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg class="pw-icon-hide" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3l18 18" />
                                    <path d="M10.6 10.6A2 2 0 0 0 13.4 13.4" />
                                    <path d="M9.9 5.2A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17.7 17.7 0 0 1-4.1 5" />
                                    <path d="M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.6 0 3.1-.4 4.4-1.1" />
                                </svg>
                            </button>
                        </div>
                        <small class="profile-hint" id="new-password-hint">Tối thiểu 8 ký tự, tối đa 72 byte.</small>
                        <div class="profile-pw-meter" aria-live="polite">
                            <div class="profile-pw-meter-track" aria-hidden="true">
                                <div class="profile-pw-meter-fill" data-pw-meter-fill></div>
                            </div>
                            <span class="profile-pw-strength-label" data-pw-strength-label>Chưa nhập mật khẩu mới</span>
                        </div>
                        <ul class="profile-pw-rules" aria-label="Tiêu chí mật khẩu">
                            <li data-pw-rule="length">Ít nhất 8 ký tự</li>
                            <li data-pw-rule="mix">Kết hợp chữ cái và chữ số hoặc ký tự đặc biệt</li>
                            <li data-pw-rule="match">Khớp với ô nhập lại mật khẩu</li>
                        </ul>
                        @error('password')
                            <p class="profile-error" id="new-password-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="profile-field">
                        <label for="password_confirmation">Nhập lại mật khẩu mới</label>
                        <div class="profile-pw-wrap">
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror
                                required
                            >
                            <button type="button" class="profile-pw-toggle" data-pw-toggle aria-label="Hiện mật khẩu" aria-pressed="false">
                                <svg class="pw-icon-show" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg class="pw-icon-hide" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3l18 18" />
                                    <path d="M10.6 10.6A2 2 0 0 0 13.4 13.4" />
                                    <path d="M9.9 5.2A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17.7 17.7 0 0 1-4.1 5" />
                                    <path d="M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.6 0 3.1-.4 4.4-1.1" />
                                </svg>
                            </button>
                        </div>
                        @error('password_confirmation')
                            <p class="profile-error" id="password-confirmation-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="profile-form-actions">
                        <button class="button profile-submit" type="submit">Đổi mật khẩu</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</section>
@endsection
