@extends('layouts.owner')

@section('title', 'Quên mật khẩu')

@section('content')
    <section class="wrap auth-wrap">
        <div class="auth-panel">
            <h1>Quên mật khẩu</h1>
            <p class="muted">Nhập email của tài khoản để nhận liên kết đặt lại mật khẩu.</p>
            <form class="auth-form" method="POST" action="{{ route('password.email') }}" novalidate>
                @csrf
                <x-auth-field name="email" label="Email" type="email" autocomplete="email" maxlength="255"
                    :autofocus="$errors->has('email')" />
                <button class="button" type="submit">Gửi liên kết đặt lại</button>
            </form>
            <p class="auth-switch"><a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
        </div>
    </section>
@endsection
