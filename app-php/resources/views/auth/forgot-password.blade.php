@extends('layouts.auth')

@section('title', 'Quên mật khẩu')

@section('content')
    <h1>Quên mật khẩu</h1>
    <p class="auth-lead">Nhập email của tài khoản để nhận liên kết đặt lại mật khẩu.</p>
    <form class="auth-form" method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-auth-field name="email" label="Email" type="email" autocomplete="email" maxlength="255"
            :autofocus="$errors->has('email')" />
        <button class="button" type="submit">Gửi liên kết đặt lại</button>
    </form>
    <p class="auth-switch"><a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
@endsection
