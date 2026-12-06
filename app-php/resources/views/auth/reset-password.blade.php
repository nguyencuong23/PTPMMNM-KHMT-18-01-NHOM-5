@extends('layouts.owner')

@section('title', 'Đặt lại mật khẩu')

@section('content')
    <section class="wrap auth-wrap">
        <div class="auth-panel">
            <h1>Đặt lại mật khẩu</h1>
            <form class="auth-form" method="POST" action="{{ route('password.update') }}" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                @error('token')
                    <p class="form-error" role="alert">{{ $message }}</p>
                @enderror
                <x-auth-field name="email" label="Email" type="email" autocomplete="email" maxlength="255" :value="$email" />
                <x-auth-field name="password" label="Mật khẩu mới" type="password" autocomplete="new-password" hint="Ít nhất 8 ký tự." />
                <x-auth-field name="password_confirmation" label="Nhập lại mật khẩu" type="password" autocomplete="new-password" />
                <button class="button" type="submit">Lưu mật khẩu mới</button>
            </form>
            <p class="auth-switch"><a href="{{ route('password.request') }}">Gửi lại liên kết</a></p>
        </div>
    </section>
@endsection
