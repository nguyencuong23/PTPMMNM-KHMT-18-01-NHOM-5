@props(['categorySlug' => null])

<section class="tableware" aria-labelledby="tableware-title" data-tableware="{{ route('products.suggest', ['codes' => '23664,23251,37330']) }}">
    <div class="breakfast">
        <img src="{{ asset('images/banners/breakfast.webp') }}" width="1536" height="1024" alt="Cốc hoa và cốc viền đỏ trên bàn ăn sáng, ảnh minh họa" fetchpriority="high">
        <div class="breakfast-copy">
            <h1 id="tableware-title">Góc bàn ăn</h1>
            <a href="{{ $categorySlug ? route('home', ['category' => $categorySlug]) : route('home') }}#san-pham">
                Xem sản phẩm
                <svg width="20" height="20" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h17m-6-6 6 6-6 6"/></svg>
            </a>
        </div>
        @foreach (['23664' => 'flower', '23251' => 'rim'] as $code => $style)
            <button type="button" class="cup-pin cup-{{ $style }}" data-pin="{{ $code }}" aria-expanded="false" aria-controls="cup-preview" hidden>
                <svg width="18" height="18" viewBox="0 0 18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 9h12M9 3v12"/></svg>
            </button>
        @endforeach
        <a id="cup-preview" class="cup-preview" aria-hidden="true" tabindex="-1">
            <span></span><b></b>
            <svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10h14m-6-6 6 6-6 6"/></svg>
        </a>
    </div>
    <div class="tableware-picks">
        <header><h2>Cốc cho buổi sáng</h2></header>
        <ul aria-label="Cốc cho buổi sáng" aria-busy="true"></ul>
        <p hidden role="status">Chưa tải được gợi ý. <button type="button">Thử lại</button></p>
    </div>
    @foreach (['23664', '23251', '37330'] as $code)
        <template data-code="{{ $code }}">
            <li data-cup="{{ $code }}">
                <a>
                    <img width="96" height="96" alt="" decoding="async">
                    <span><strong></strong><b></b></span>
                </a>
            </li>
        </template>
    @endforeach
</section>
