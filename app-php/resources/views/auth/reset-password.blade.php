@extends('layouts.auth')

@section('title', 'Đặt lại mật khẩu')

@section('form_icon')
    <rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>
@endsection

@section('content')
    <h1 id="auth-heading">Đặt lại mật khẩu</h1>
    <p class="auth-lead">Nhập mật khẩu mới cho tài khoản của bạn.</p>
    <form class="auth-form" method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-auth-field name="email" label="Email" type="email" autocomplete="email" maxlength="255" :value="$email" />
        <x-auth-field name="password" label="Mật khẩu mới" type="password" autocomplete="new-password" hint="Ít nhất 8 ký tự." />
        <x-auth-field name="password_confirmation" label="Nhập lại mật khẩu" type="password" autocomplete="new-password" />
        <button class="button" type="submit">Lưu mật khẩu mới <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></button>
    </form>
    <p class="auth-switch"><a href="{{ route('password.request') }}">Gửi lại liên kết</a></p>
@endsection
