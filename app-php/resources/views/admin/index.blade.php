@extends('layouts.owner')

@section('title', 'Quản trị cửa hàng')

@section('content')
    <h1>Quản trị cửa hàng</h1>
    <p>{{ auth()->user()->name }}</p>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Đăng xuất</button>
    </form>
@endsection
