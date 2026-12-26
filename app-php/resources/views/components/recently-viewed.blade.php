@props(['products'])

@if ($products->isNotEmpty())
    <section class="recently-viewed" aria-labelledby="recently-viewed-title">
        <div class="mp-section-bar">
            <div class="mp-section-title">
                <h2 id="recently-viewed-title">Sản phẩm đã xem gần đây</h2>
                <span class="mp-count-pill">{{ $products->count() }} sản phẩm</span>
            </div>
            <form method="post" action="{{ route('recently-viewed.clear') }}" class="recently-viewed-clear-form">
                @csrf
                @method('DELETE')
                <button type="submit" class="recently-viewed-clear-btn">Xóa lịch sử xem</button>
            </form>
        </div>

        <ul class="mp-product-grid">
            @foreach ($products as $viewed)
                <x-market-card :product="$viewed" :quick-add="true" />
            @endforeach
        </ul>
    </section>
@endif
