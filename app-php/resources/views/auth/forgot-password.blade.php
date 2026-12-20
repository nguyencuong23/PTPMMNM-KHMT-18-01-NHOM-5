@extends('layouts.auth')

@section('title', 'Quên mật khẩu')

@section('form_icon')
    <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 7.3 5.8a2 2 0 0 0 2.4 0L20.5 7"/>
@endsection

@section('content')
    <h1 id="auth-heading">Quên mật khẩu</h1>
    <p class="auth-lead">Nhập email của tài khoản để nhận liên kết đặt lại mật khẩu.</p>
    <form class="auth-form" method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-auth-field name="email" label="Email" type="email" autocomplete="email" maxlength="255"
            :autofocus="$errors->has('email')" />
        <button class="button" type="submit">Gửi liên kết đặt lại <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></button>
    </form>
    <p class="auth-switch"><a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
@endsection
