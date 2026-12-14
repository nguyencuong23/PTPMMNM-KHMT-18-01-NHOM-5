@extends('layouts.owner')

@section('title', 'Trang chủ')

@section('content')
    <div class="wrap storefront">
        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif

        <section class="hero">
            <div class="hero-copy">
                <h1>Đồ thiết yếu<br>mỗi ngày.</h1>
                <p>Từ bàn chải đến kem đánh răng, tìm những món bạn dùng mỗi ngày ở cùng một nơi.</p>
                <a class="button" href="#san-pham">Xem sản phẩm</a>
            </div>
            <img class="hero-photo" src="{{ asset('images/essentials.jpg') }}" alt="Bàn chải xanh và tuýp kem đánh răng trên kệ đá" width="1536" height="1024" fetchpriority="high">
        </section>

        <section class="collection" id="san-pham">
            <h2>Sản phẩm mẫu</h2>
            <p class="muted">Danh mục minh họa cho bản demo.</p>
            <ul class="product-list">
                <li><strong>Bàn chải đánh răng</strong><span>Lông mềm</span></li>
                <li><strong>Kem đánh răng</strong><span>Vị bạc hà</span></li>
            </ul>
        </section>
    </div>
@endsection
