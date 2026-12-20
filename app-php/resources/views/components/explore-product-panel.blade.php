@once('toast-script')
<script src="{{ asset('toast.js') }}" defer></script>
@endonce
<aside class="living-panel" data-living-panel hidden aria-labelledby="living-product-title">
    <header class="living-panel-head">
        <button class="living-sheet-toggle" type="button" data-sheet-toggle aria-expanded="false" aria-controls="living-product-body">Mở rộng</button>
        <a href="{{ route('cart') }}">Xem giỏ hàng</a>
        <button type="button" class="living-panel-close" data-close aria-label="Đóng thông tin sản phẩm">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
    </header>
    <div class="living-panel-scroll" id="living-product-body">
        <figure class="living-product-image"><img data-photo alt=""><figcaption data-caption></figcaption></figure>
        <h2 id="living-product-title"></h2>
        <p class="living-panel-code" data-code></p>
        <div class="living-panel-price"><strong data-price></strong><span data-stock></span></div>
        <form class="living-buy-form" data-buy method="post">
            @csrf
            <label for="living-sku">Quy cách</label>
            <select id="living-sku" name="sku_id"></select>
            <p data-attributes hidden></p>
            <label for="living-quantity">Số lượng</label>
            <div class="living-quantity">
                <button type="button" aria-label="Giảm số lượng" data-decrease>−</button>
                <input id="living-quantity" type="number" inputmode="numeric" name="quantity" min="1" required value="1">
                <button type="button" aria-label="Tăng số lượng" data-increase>+</button>
            </div>
            <p class="living-form-error" role="alert" data-error hidden></p>
            @auth
                <button type="submit" class="button living-buy-button" data-submit>Thêm vào giỏ hàng</button>
            @else
                <a class="button living-buy-button" data-living-login href="{{ route('login') }}">Đăng nhập để mua</a>
            @endauth
        </form>
        <a class="living-detail-link" data-detail>Xem chi tiết sản phẩm <span aria-hidden="true">↗</span></a>
        <p class="living-model-note">Mô hình 3D minh họa. Vui lòng xem ảnh và quy cách thực tế trước khi chọn mua.</p>
        <section class="living-related">
            <h3>Thường mua cùng</h3>
            <div data-related aria-live="polite"></div>
        </section>
    </div>
</aside>
<template id="living-toast-template"><x-toast message="" /></template>
