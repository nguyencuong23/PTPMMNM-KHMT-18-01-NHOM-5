@extends('layouts.owner')
@section('title', 'Giỏ hàng')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
    <link rel="stylesheet" href="{{ asset('cart.css') }}?v={{ filemtime(public_path('cart.css')) }}">
    <script defer src="{{ asset('cart-ajax.js') }}?v={{ filemtime(public_path('cart-ajax.js')) }}"></script>
@endpush
@section('content')
<section class="wrap cart-page">
    <nav class="mp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Giỏ hàng</span>
    </nav>

    <header class="cart-heading">
        <div class="cart-heading-title">
            <h1>Giỏ hàng</h1>
            @if ($items)
                <span class="cart-count-pill" data-cart-total-qty="plain">{{ $totalQty }} sản phẩm</span>
            @endif
        </div>
        @if ($items)
            <a class="cart-continue-link" href="{{ route('home') }}#san-pham">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5m6-6-6 6 6 6"/>
                </svg>
                Tiếp tục mua sắm
            </a>
        @endif
    </header>

    @if (!$items)
        <div class="empty-basket">
            <div class="empty-basket-icon" aria-hidden="true">
                <x-brand-mark size="56" />
            </div>
            <h2>Giỏ hàng đang trống.</h2>
            <p class="muted">Chọn sản phẩm để thêm vào giỏ hàng.</p>
            <a class="button" href="{{ route('home') }}#san-pham">Tiếp tục mua sắm</a>
        </div>
    @else
        <div class="cart-layout @if($suggestions === null || $suggestions) has-suggestions @endif">
            <div class="cart-shop-card">
                <p class="cart-warn" role="alert" data-cart-error hidden></p>
                <ul class="cart-lines">
                    @foreach ($items as $item)
                        @php($product = $item['product'])
                        @php($sku = $item['sku'])
                        <li class="cart-line @if(!$item['valid']) is-unavailable @endif">
                            <div class="cart-info">
                                <form method="post" action="{{ route('cart.select') }}" class="cart-selection">
                                    @csrf
                                    <input type="hidden" name="line" value="{{ $item['lineId'] }}">
                                    <input type="hidden" name="page" value="{{ $page->currentPage() }}">
                                    <label>
                                        <input type="checkbox" name="checked" value="1" @checked(in_array($item['lineId'], $selected)) onchange="this.form.requestSubmit()" aria-label="Chọn mua {{ $product?->name }} {{ $sku?->label ?: $sku?->code }}">
                                    </label>
                                    <noscript><button type="submit">Cập nhật lựa chọn</button></noscript>
                                </form>
                                <div class="cart-thumb">
                                    @if ($product)
                                        <x-catalog-photo :product="$product" :sku="$sku" />
                                    @else
                                        <span class="cart-thumb-fallback" aria-hidden="true">×</span>
                                    @endif
                                </div>
                                <div class="cart-info-text">
                                    @if ($product?->is_active && $sku)
                                        <a class="cart-item-name" href="{{ route('products.show', [$product, 'sku' => $sku->id]) }}">{{ $product->name }}</a>
                                        <div class="cart-item-meta">
                                            <span class="cart-item-sku">{{ $sku->code }} {{ $sku->label ? '· '.$sku->label : '' }}</span>
                                            <span class="cart-item-mobile-unit">{{ App\Cart::display($sku->unit_price) }} / {{ $sku->unit ?: "món" }}</span>
                                        </div>
                                        <span class="cart-stock">{{ $sku->stockSummary()['label'] }}</span>
                                        @if ($sku->sellable() && $sku->stock < $item['quantity'])
                                            <span class="cart-warn">Hãy giảm số lượng còn tối đa {{ $sku->stock }}.</span>
                                        @endif
                                        @if ($item['changed'])
                                            <button class="button button-outline" form="quantity-{{ $item['lineId'] }}" name="action" value="accept">Chấp nhận giá mới {{ App\Cart::display($sku->unit_price) }}</button>
                                        @endif
                                        @if ($product->skus->count() > 1)
                                            <form class="cart-switch" method="post" action="{{ route('cart.update', $product) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="version" value="{{ $version }}">
                                <input type="hidden" name="page" value="{{ $page->currentPage() }}">
                                <input type="hidden" name="sku_id" value="{{ $sku?->id }}">
                                                <select class="choice" name="target_sku_id" aria-label="Quy cách {{ $product->name }}">
                                                    @foreach ($product->skus as $option)
                                                        <option value="{{ $option->id }}" @selected($option->is($sku)) @disabled(!$option->sellable())>{{ $option->label ?: $option->code }} @unless($option->is($sku)) · {{ $option->formattedUnitPrice() }} · {{ $option->stockSummary()['label'] }} @endunless</option>
                                                    @endforeach
                                                </select>
                                                <button class="button button-outline" name="action" value="switch">Đổi</button>
                                            </form>
                                        @endif
                                    @else
                                        <strong class="cart-item-name">Sản phẩm đã ngừng bán</strong>
                                        <span class="cart-item-badge-off">Không khả dụng</span>
                                    @endif
                                </div>
                            </div>

                            <form class="cart-stepper-form" aria-label="{{ $product?->name }} {{ $sku?->label ?: $sku?->code }}" data-line="{{ $item['lineId'] }}" data-limit="{{ min(999, $sku?->stock ?? 0) }}"  id="quantity-{{ $item['lineId'] }}" method="post" action="{{ route('cart.update', $item['id']) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="version" value="{{ $version }}">
                                <input type="hidden" name="page" value="{{ $page->currentPage() }}">
                                <input type="hidden" name="sku_id" value="{{ $sku?->id }}">
                                <input type="hidden" name="line_id" value="{{ $item['lineId'] }}">
                                <div class="cart-stepper-group">
                                    @if ($item['quantity'] === 1)
                                        <button type="button" class="cart-qty-btn" data-confirm-remove aria-haspopup="dialog" aria-label="Giảm số lượng">−</button>
                                    @else
                                        <button type="submit" class="cart-qty-btn" name="action" value="minus" aria-label="Giảm số lượng">−</button>
                                    @endif
                                    <span class="cart-qty-value" aria-live="polite" aria-label="Số lượng hiện tại">{{ $item['quantity'] }}</span>
                                    @if ($item['valid'] && !$item['changed'])
                                        <button @disabled($item['quantity'] >= min(999, $sku->stock)) type="submit" class="cart-qty-btn" name="action" value="plus" aria-label="Tăng số lượng">+</button>
                                    @else
                                        <button type="button" class="cart-qty-btn" disabled aria-label="Không thể tăng">+</button>
                                    @endif
                                </div>
                            </form>

                            <div class="cart-subtotal-col">
                                @if ($product)
                                    <strong class="cart-subtotal">{{ App\Cart::display(App\Cart::decimal($item['subtotal'])) }}</strong>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </div>

                            <div class="cart-remove-col">
                                <button
                                    type="button"
                                    class="cart-remove-btn"
                                    form="quantity-{{ $item['lineId'] }}"
                                    data-confirm-remove
                                    aria-haspopup="dialog"
                                    aria-label="Xóa {{ $product?->name ?? 'sản phẩm' }} {{ $sku?->label }} {{ $sku?->code }}"
                                >
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                    </svg>
                                    <span>Xóa</span>
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <x-pagination :paginator="$page" label="Phân trang giỏ hàng" unit="dòng sản phẩm" />
            </div>

            <aside class="cart-receipt" aria-label="Tóm tắt và xác nhận đơn hàng">
                <div class="receipt-head">
                    <h2>Đơn hàng của bạn</h2>
                    <svg width="64" height="52" viewBox="0 0 64 52" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round">
                        <path fill="var(--color-accent-hover)" d="m12 14 20-9 21 9v23l-21 10-20-10Z"/>
                        <path d="m12 14 20 10 21-10M32 24v23M22 10l20 10v9l5-2v-9L27 7M17 31l8 4M4 21h4M1 28h6"/>
                    </svg>
                </div>
                <div class="receipt-line">Đã chọn <strong data-cart-selected-qty>{{ $selection['quantity'] }} sản phẩm</strong></div>
                <div class="receipt-line">Phí giao <strong>Tính theo địa chỉ</strong></div>
                <div class="cart-checkout-right">
                    @if ($selection['quantity'] && !$selection['available'])
                        <p class="cart-warn">Kiểm tra giá mới, quy cách và số lượng các món trong giỏ.</p>
                    @endif

                    <div class="cart-checkout-total" aria-live="polite" aria-atomic="true">
                        <h2 data-cart-total-heading>Tạm tính {{ App\Cart::display(App\Cart::decimal($selection['total'])) }}</h2>
                    </div>

                    @if ($selection['available'])
                        <a class="button cart-checkout-btn" href="{{ route('checkout.create', ['selected' => 1]) }}">Tiếp tục đặt hàng <svg width="22" height="22" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h17m-6-6 6 6-6 6"/></svg></a>
                    @elseif (!$selection['quantity'])
                        <p class="muted">Chọn sản phẩm bạn muốn mua.</p>
                    @endif
                </div>
            </aside>

            @if ($suggestions === null || $suggestions)
                <section class="suggestions" aria-labelledby="suggestions-title">
                    <div class="suggestions-head">
                        <h2 id="suggestions-title">Có thể bạn cũng thích</h2>
                    </div>
                    @if ($suggestions === null)
                        <div class="suggestion-fallback">
                            <p>Tạm thời chưa lấy được gợi ý. Bạn vẫn có thể mua hàng.</p>
                            <a class="button button-outline" href="{{ route('cart') }}">Thử lại</a>
                        </div>
                    @else
                        <div class="suggestions-grid">
                            <x-suggestion-cards :suggestions="$suggestions" />
                        </div>
                        @if (!empty($hasMoreSuggestions))
                            <button type="button" class="button button-outline suggestions-more-btn" data-suggestions-more data-url="{{ route('cart.suggestions') }}" data-next-offset="{{ count($suggestions) }}">Xem thêm</button>
                        @endif
                    @endif
                </section>
            @endif
        </div>
    @endif
</section>

<dialog id="remove-item" aria-labelledby="remove-question" aria-describedby="remove-name">
    <h2 id="remove-question">Bỏ sản phẩm khỏi giỏ?</h2>
    <p id="remove-name" data-remove-name></p>
    <div class="confirm-bar">
        <button type="button" class="button button-outline" autofocus>Giữ lại</button>
        <button type="submit" class="button" name="action" value="remove">Bỏ khỏi giỏ</button>
    </div>
</dialog>

<script>
    const removeDialog = document.getElementById('remove-item');
    const confirmRemoval = removeDialog.querySelector('[value="remove"]');
    document.querySelector('.cart-page').addEventListener('click', (event) => {
        const button = event.target.closest('[data-confirm-remove]');
        if (!button) return;
        const row = button.closest('.cart-line');
        removeDialog.querySelector('[data-remove-name]').textContent = [
            row.querySelector('.cart-item-name').textContent,
            row.querySelector('.cart-item-sku')?.textContent,
            'Số lượng ' + row.querySelector('.cart-qty-value').textContent
        ].filter(Boolean).join(' · ');
        confirmRemoval.setAttribute('form', button.form.id);
        removeDialog.showModal();
    });
    removeDialog.querySelector('[autofocus]').addEventListener('click', () => removeDialog.close());

    const moreBtn = document.querySelector('[data-suggestions-more]');
    if (moreBtn) {
        const section = moreBtn.closest('.suggestions');
        const grid = section.querySelector('.suggestions-grid');
        let loading = false;
        let observer = null;

        const loadMore = async () => {
            if (loading) return;
            loading = true;
            moreBtn.disabled = true;
            moreBtn.textContent = 'Đang tải...';
            try {
                const res = await fetch(moreBtn.dataset.url + '?offset=' + moreBtn.dataset.nextOffset, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                if (data.html) grid.insertAdjacentHTML('beforeend', data.html);
                if (data.next_offset) {
                    moreBtn.dataset.nextOffset = data.next_offset;
                    moreBtn.disabled = false;
                    moreBtn.textContent = 'Xem thêm';
                } else {
                    observer?.disconnect();
                    moreBtn.remove();
                }
            } catch {
                moreBtn.disabled = false;
                moreBtn.textContent = 'Xem thêm';
            } finally {
                loading = false;
            }
        };

        moreBtn.addEventListener('click', loadMore);

        if ('IntersectionObserver' in window) {
            observer = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) loadMore();
            }, {
                root: getComputedStyle(section).overflowY === 'auto' ? section : null,
                rootMargin: '250px 0px',
            });
            observer.observe(moreBtn);
        }
    }
</script>
@endsection
