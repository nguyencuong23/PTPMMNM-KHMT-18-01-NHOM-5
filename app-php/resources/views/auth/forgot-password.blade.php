@extends('layouts.owner')

@section('title', 'Quên mật khẩu')
@section('page-status', '')

@section('content')
    <section class="wrap auth-wrap">
        <div class="auth-panel">
            <h1>Quên mật khẩu</h1>
            <p class="muted">Nhập email của tài khoản để nhận liên kết đặt lại mật khẩu.</p>
            @if (session('status'))
                <p class="notice" role="status">
                    {{ session('status') }} Hãy kiểm tra hộp thư đến hoặc thư rác.
                </p>
            @endif
            <form class="auth-form" method="POST" action="{{ route('password.email') }}" novalidate>
                @csrf
                @error('mail')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
                <x-auth-field name="email" label="Email" type="email" autocomplete="email" maxlength="255"
                    :autofocus="$errors->has('email')" />
                <button class="button" type="submit">Gửi liên kết đặt lại</button>
            </form>
            <p class="auth-switch"><a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
        </div>
    </section>
@endsection
