@extends('layouts.auth')

@section('title', 'Đăng ký')

@section('form_icon')
    <circle cx="9" cy="8" r="3.5"/><path d="M2 20v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2m3-14v6m-3-3h6"/>
@endsection

@section('content')
    <h1 id="auth-heading">Tạo tài khoản</h1>
    <p class="auth-lead">Đăng ký miễn phí để mua sắm và theo dõi đơn hàng.</p>
    <form class="auth-form" method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf
        <x-auth-field name="name" label="Họ và tên" autocomplete="name" maxlength="255" />
        <x-auth-field name="username" label="Tên đăng nhập" autocomplete="username" autocapitalize="none" maxlength="32"
            hint="Từ 3–32 ký tự. Dùng chữ cái, số, dấu gạch dưới hoặc gạch ngang." />
        <x-auth-field name="email" label="Email" type="email" autocomplete="email" maxlength="255" />
        <x-auth-field name="password" label="Mật khẩu" type="password" autocomplete="new-password" hint="Ít nhất 8 ký tự." />
        <x-auth-field name="password_confirmation" label="Nhập lại mật khẩu" type="password" autocomplete="new-password" />
        <button class="button" type="submit">Tạo tài khoản <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></button>
    </form>
    <p class="auth-switch">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
@endsection
