@extends('layouts.auth')

@section('title', 'Đăng nhập')

@section('form_icon')
    <path d="M13 4h6a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-6M4 12h11m-4-4 4 4-4 4"/>
@endsection

@section('content')
    <h1 id="auth-heading">Đăng nhập</h1>
    <p class="auth-lead">Dùng email hoặc tên đăng nhập của bạn để tiếp tục.</p>
    <form class="auth-form" method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf
        @if (is_string(request()->query('living')) && preg_match('/^[A-Za-z0-9_-]{1,32}$/D', request()->query('living')))
            <input type="hidden" name="living" value="{{ request()->query('living') }}">
        @endif
        <x-auth-field name="login" label="Email hoặc tên đăng nhập" autocomplete="username" autocapitalize="none" maxlength="255" />
        <x-auth-field name="password" label="Mật khẩu" type="password" autocomplete="current-password" />
        <div class="auth-options">
            <label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ghi nhớ đăng nhập</label>
            <a href="{{ route('password.request') }}">Quên mật khẩu?</a>
        </div>
        @error('remember')
            <p class="form-error" role="alert">{{ $message }}</p>
        @enderror
        <button class="button" type="submit">Đăng nhập <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></button>
    </form>
    <p class="auth-switch">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký ngay</a></p>
@endsection
