@extends('layouts.owner')

@section('title', 'Đăng nhập quản trị')

@section('content')
    <h1>Đăng nhập quản trị</h1>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="field">
            <label for="login">Email hoặc username</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}"
                autocomplete="username" maxlength="255" required
                @error('login') aria-invalid="true" aria-describedby="login-error" @enderror>
            @error('login')
                <p class="error" id="login-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password">Mật khẩu</label>
            <input id="password" name="password" type="password" autocomplete="current-password"
                maxlength="72" required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')
                <p class="error" id="password-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit">Đăng nhập</button>
    </form>
@endsection
