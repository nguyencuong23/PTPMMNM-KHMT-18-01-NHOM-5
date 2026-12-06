@extends('layouts.owner')

@section('title', 'Đăng nhập')

@section('content')
    <section class="wrap auth-wrap">
        <div class="auth-panel">
            <h1>Đăng nhập</h1>
            <p class="muted">Dùng email hoặc tên đăng nhập của bạn.</p>
            <form class="auth-form" method="POST" action="{{ route('login.store') }}" novalidate>
                @csrf
                <x-auth-field name="login" label="Email hoặc tên đăng nhập" autocomplete="username" autocapitalize="none" maxlength="255" />
                <x-auth-field name="password" label="Mật khẩu" type="password" autocomplete="current-password" />
                <div class="auth-options">
                    <label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ghi nhớ đăng nhập</label>
                    <a href="{{ route('password.request') }}">Quên mật khẩu?</a>
                </div>
                @error('remember')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
                <button class="button" type="submit">Đăng nhập</button>
            </form>
            <p class="auth-switch">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></p>
        </div>
    </section>
@endsection
