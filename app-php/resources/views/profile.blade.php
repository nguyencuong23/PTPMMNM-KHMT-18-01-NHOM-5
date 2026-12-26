@extends('layouts.owner')

@section('title', 'Tài khoản của tôi')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('profile.css') }}?v={{ filemtime(public_path('profile.css')) }}">
@endpush

@section('content')
@php
    $previous = static function (string $field, string $fallback = ''): string {
        $input = old($field, $fallback);

        return is_scalar($input) ? (string) $input : $fallback;
    };
@endphp
<section class="wrap profile-page" aria-labelledby="profile-heading">
    <a class="profile-back" href="{{ route('home') }}">← Quay lại cửa hàng</a>

    <header class="profile-head">
        <div class="profile-identity">
            <span class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}</span>
            <div>
                <h1 id="profile-heading">{{ $user->name }}</h1>
                <p class="profile-role">{{ $user->is_owner ? 'Tài khoản quản trị' : 'Tài khoản khách hàng' }} · &#64;{{ $user->username }}</p>
            </div>
        </div>

        <nav class="profile-stats" aria-label="Tiện ích tài khoản">
            <a class="profile-stat-link" href="{{ route('orders.index') }}">Đơn hàng <strong>{{ $stats['orders'] }}</strong></a>
            <a class="profile-stat-link" href="{{ route('wishlist.index') }}">Yêu thích <strong>{{ $stats['wishlist'] }}</strong></a>
            <a class="profile-stat-link" href="{{ route('addresses.index') }}">Địa chỉ <strong>{{ $stats['addresses'] }}</strong></a>
        </nav>
    </header>

    <div class="profile-grid">
        <section class="profile-card" aria-labelledby="profile-info-heading">
            <h2 id="profile-info-heading">Thông tin tài khoản</h2>
            <p class="profile-card-desc">Cập nhật họ tên, tên đăng nhập hoặc email liên hệ của bạn.</p>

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

                <button class="button profile-submit" type="submit">Lưu thông tin</button>
            </form>
        </section>

        <section class="profile-card" aria-labelledby="profile-password-heading">
            <h2 id="profile-password-heading">Đổi mật khẩu</h2>
            <p class="profile-card-desc">Dùng mật khẩu dài tối thiểu 8 ký tự và khác mật khẩu hiện tại để bảo vệ tài khoản.</p>

            <form class="profile-form" method="post" action="{{ route('profile.password') }}" novalidate>
                @csrf
                @method('PUT')

                <div class="profile-field">
                    <label for="current_password">Mật khẩu hiện tại</label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror
                        required
                    >
                    @error('current_password')
                        <p class="profile-error" id="current-password-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="profile-field">
                    <label for="new_password">Mật khẩu mới</label>
                    <input
                        id="new_password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        aria-describedby="{{ trim('new-password-hint '.($errors->has('password') ? 'new-password-error' : '')) }}"
                        @error('password') aria-invalid="true" @enderror
                        required
                    >
                    <small class="profile-hint" id="new-password-hint">Tối thiểu 8 ký tự, tối đa 72 byte.</small>
                    @error('password')
                        <p class="profile-error" id="new-password-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="profile-field">
                    <label for="password_confirmation">Nhập lại mật khẩu mới</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror
                        required
                    >
                    @error('password_confirmation')
                        <p class="profile-error" id="password-confirmation-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button class="button profile-submit" type="submit">Đổi mật khẩu</button>
            </form>
        </section>
    </div>
</section>
@endsection
