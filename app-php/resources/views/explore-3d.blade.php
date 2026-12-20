@extends('layouts.owner')
@section('title', 'Khám phá không gian sống 3D')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('living/space.css') }}">
    <link rel="stylesheet" href="{{ asset('living/panel.css') }}">
    <script type="importmap">{"imports":{"three":"{{ asset('living/lib/three.module.min.js') }}","three/addons/":"{{ asset('living/lib') }}/"}}</script>
    <script>window.livingItems = {{ Js::from($items) }};</script>
    <script type="module" src="{{ asset('living/main.js') }}"></script>
@endpush

@section('content')
@php
    $rooms = ['all'=>'Tổng quan','living'=>'Phòng khách','kitchen'=>'Bếp','bedroom'=>'Phòng ngủ','bathroom'=>'Phòng tắm'];
    $tools = [
        'home'=>['Đặt lại góc nhìn','M3 11 12 3l9 8M6 9v11h12V9M10 20v-6h4v6'],
        'in'=>['Phóng to','M5 12h14M12 5v14'],
        'out'=>['Thu nhỏ','M5 12h14'],
        'pins'=>['Dấu sản phẩm','M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0M14 10a2 2 0 1 1-4 0 2 2 0 1 1 4 0'],
        'full'=>['Toàn màn hình','M9 4H4v5m11-5h5v5M4 15v5h5m11-5v5h-5'],
    ];
@endphp
<section id="living-space" aria-label="Khám phá không gian sống 3D">
    <div class="ls-stage">
        <div class="ls-canvas">
            <canvas aria-label="Căn hộ 3D. Chọn phòng hoặc dùng danh sách sản phẩm bên dưới."></canvas>
            <div class="ls-pins"></div>
            <div class="ls-tip" hidden></div>
        </div>
        <header class="ls-heading">
            <h1>Không gian sống <span>3D</span></h1>
            <nav aria-label="Chọn phòng">
                @foreach($rooms as $key => $room)
                    <button type="button" data-room="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}">{{ $room }}</button>
                @endforeach
            </nav>
        </header>
        <div class="ls-tools" role="group" aria-label="Góc nhìn">
            @foreach ($tools as $key => [$label,$path])
                <button type="button" data-tool="{{ $key }}" aria-label="{{ $label }}" title="{{ $label }}" @if($key==='pins') aria-pressed="true" @endif>
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                </button>
            @endforeach
        </div>
        <div class="ls-status" role="status" hidden>
            <p>Đang chuẩn bị căn hộ…</p>
            <button type="button" class="button" hidden>Thử lại</button>
        </div>
        <div class="ls-foot">
            <button type="button" class="ls-lite" aria-pressed="false">Chế độ nhẹ</button>
            <span>Kéo để xoay · Cuộn để thu phóng · Chọn dấu + để xem món đồ</span>
            <a href="#room-list" class="ls-list-link">Xem sản phẩm ({{ count($items) }}) ↓</a>
        </div>
        <button type="button" class="ls-pairs" hidden>Xem vị trí món mua cùng</button>
        <x-explore-product-panel />
    </div>
    <section id="room-list" tabindex="-1">
        <div class="ls-list-head">
            <h2>Tất cả sản phẩm <span></span></h2>
            <a href="#living-space">Về căn hộ ↑</a>
            <a href="{{ route('home') }}">Về cửa hàng</a>
        </div>
        <p>Dấu + giúp bạn chọn món trong căn hộ. Danh sách dưới đây gồm cả những món đang khuất. Hình ảnh và mô hình mang tính minh họa.</p>
        @foreach(array_slice($rooms,1) as $key => $room)
            <section data-group="{{ $key }}">
                <h3>{{ $room }}</h3>
                <div class="ls-grid">
                    @forelse(collect($items)->where('room',$key) as $item)
                        <a data-code="{{ $item['code'] }}" href="{{ $item['url'] }}">
                            <img loading="lazy" src="{{ $item['image'] }}" width="64" height="64" alt="">
                            <span>{{ $item['name'] }}<small>{{ $item['code'] }} · {{ $item['stockLabel'] }}</small>
                            <strong>{{ $item['priceLabel'] }}</strong></span>
                        </a>
                    @empty
                        <p>Phòng này hiện chưa có sản phẩm.</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </section>
</section>
@endsection
