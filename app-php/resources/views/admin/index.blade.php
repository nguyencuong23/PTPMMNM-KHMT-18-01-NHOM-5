@extends('layouts.owner')

@section('title', 'Quản trị cửa hàng')

@section('content')
    <div class="wrap admin">
        <h1>Quản trị cửa hàng</h1>
        <p class="muted">Xin chào, {{ auth()->user()->name }}.</p>

        <section class="admin-panel">
            <h2>Khu vực quản lý</h2>
            <p class="muted">Các mục dưới đây minh họa bố cục trang quản trị.</p>
            <dl class="admin-list">
                <div><dt>Sản phẩm</dt><dd>Danh mục và thông tin mặt hàng</dd></div>
                <div><dt>Hóa đơn</dt><dd>Đơn hàng và lịch sử mua</dd></div>
                <div><dt>Gợi ý mua cùng</dt><dd>Các cặp mặt hàng và hóa đơn liên quan</dd></div>
            </dl>
        </section>
    </div>
@endsection
