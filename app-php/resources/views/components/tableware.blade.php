@props(['categorySlug' => null])

<section class="tableware" aria-labelledby="tableware-title" data-tableware="{{ route('products.suggest', ['codes' => '23664,23251,37330']) }}">
    <div class="breakfast">
        <img src="{{ asset('images/banners/breakfast.webp') }}" width="1536" height="1024" alt="Cốc hoa và cốc viền đỏ trên bàn ăn sáng, ảnh minh họa" fetchpriority="high">
        <div class="breakfast-copy">
            <h1 id="tableware-title">Góc<br>nhà bếp</h1>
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
                    <svg viewBox="0 0 96 80" width="96" height="80" aria-hidden="true" stroke="var(--color-primary-deep)" stroke-width="2.5" stroke-linejoin="round" fill="var(--color-surface)">
                        <ellipse cx="46" cy="68" rx="33" ry="4" stroke="none" fill="var(--color-divider)"/>
                        <path d="M59 24c36-17 37 35 0 31v-7c26 1 24-30 0-16Z"/>
                        <path d="M13 16h54l-3 37q-1 14-24 14T16 53Z" @if($code === '37330') fill="var(--color-primary)" @endif/>
                        <ellipse cx="40" cy="16" rx="27" ry="7" fill="var(--color-photo-bg)" @if($code === '23251') stroke="var(--color-error)" stroke-width="4" @endif/>
                        @if ($code === '23664')
                            <path d="M39 61V40m0 17q-9 0-11-8 9 0 11 8m0-5q9 0 12-7-9 0-12 7" fill="var(--color-primary)"/>
                            <path d="M39 31c-6-11-15 0-7 4-11 6 0 15 7 7 5 10 16-1 8-6 9-6-3-14-8-5Z" fill="var(--color-accent-hover)" stroke-width="1.6"/>
                            <circle cx="39" cy="36" r="3" fill="var(--color-accent)" stroke="none"/>
                        @elseif ($code === '37330')
                            <path d="M25 33h.1M40 35h.1M55 33h.1M33 45h.1M48 45h.1M26 54h.1M40 56h.1M54 54h.1" stroke="var(--color-surface)" stroke-width="6" stroke-linecap="round"/>
                        @else
                            <path d="M18 56q20 10 44 0" fill="none" stroke="var(--color-error)"/>
                        @endif
                    </svg>
                    <span><strong></strong><b></b></span>
                </a>
            </li>
        </template>
    @endforeach
</section>
