@extends('layouts.owner')

@section('title', 'Đăng ký')

@section('content')
    <section class="wrap auth-wrap">
        <div class="auth-panel">
            <h1>Tạo tài khoản</h1>
            <form class="auth-form" method="POST" action="{{ route('register.store') }}" novalidate>
                @csrf
                <x-auth-field name="name" label="Họ và tên" autocomplete="name" maxlength="255" />
                <x-auth-field name="username" label="Tên đăng nhập" autocomplete="username" autocapitalize="none" maxlength="32"
                    hint="Từ 3–32 ký tự. Dùng chữ cái, số, dấu gạch dưới hoặc gạch ngang." />
                <x-auth-field name="email" label="Email" type="email" autocomplete="email" maxlength="255" />
                <x-auth-field name="password" label="Mật khẩu" type="password" autocomplete="new-password" hint="Ít nhất 8 ký tự." />
                <x-auth-field name="password_confirmation" label="Nhập lại mật khẩu" type="password" autocomplete="new-password" />
                <button class="button" type="submit">Tạo tài khoản</button>
            </form>
            <p class="auth-switch">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
        </div>
    </section>
@endsection
