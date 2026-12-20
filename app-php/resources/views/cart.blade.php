@extends('layouts.owner')
@section('title', 'Giỏ hàng')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
    <link rel="stylesheet" href="{{ asset('cart.css') }}?v={{ filemtime(public_path('cart.css')) }}">
    <script defer src="{{ asset('cart-ajax.js') }}?v={{ filemtime(public_path('cart-ajax.js')) }}"></script>
@endpush
@section('content')
@php
    $totalQty = $items ? array_sum(array_column($items, 'quantity')) : 0;
@endphp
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
        <div class="cart-layout">
            <div class="cart-shop-card">
                <ul class="cart-lines">
                    @foreach ($items as $item)
                        @php($product = $item['product'])
                        <li class="cart-line @if(!$product) is-unavailable @endif">
                            <div class="cart-info">
                                <div class="cart-thumb">
                                    @if ($product)
                                        <x-catalog-photo :product="$product" />
                                    @else
                                        <span class="cart-thumb-fallback" aria-hidden="true">×</span>
                                    @endif
                                </div>
                                <div class="cart-info-text">
                                    @if ($product)
                                        <a class="cart-item-name" href="{{ route('products.show', $product) }}">{{ $product->displayName() }}</a>
                                        <div class="cart-item-meta">
                                            <span class="cart-item-sku">Mã {{ $product->stock_code }}</span>
                                            <span class="cart-item-mobile-unit">{{ App\Cart::display($product->unit_price) }} / món</span>
                                        </div>
                                    @else
                                        <strong class="cart-item-name">Sản phẩm đã ngừng bán</strong>
                                        <span class="cart-item-badge-off">Không khả dụng</span>
                                    @endif
                                </div>
                            </div>

                            <form class="cart-stepper-form" id="quantity-{{ $item['id'] }}" method="post" action="{{ route('cart.update', $item['id']) }}">
                                @csrf @method('PATCH')
                                <div class="cart-stepper-group">
                                    @if ($item['quantity'] === 1)
                                        <button type="button" class="cart-qty-btn" data-confirm-remove aria-haspopup="dialog" aria-label="Giảm số lượng">−</button>
                                    @else
                                        <button type="submit" class="cart-qty-btn" name="action" value="minus" aria-label="Giảm số lượng">−</button>
                                    @endif
                                    <span class="cart-qty-value" aria-label="Số lượng hiện tại">{{ $item['quantity'] }}</span>
                                    @if ($product)
                                        <button type="submit" class="cart-qty-btn" name="action" value="plus" aria-label="Tăng số lượng">+</button>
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
                                    form="quantity-{{ $item['id'] }}"
                                    data-confirm-remove
                                    aria-haspopup="dialog"
                                    aria-label="Xóa {{ $product?->name ?? 'sản phẩm' }}"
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
            </div>

            <aside class="cart-receipt" aria-label="Tóm tắt và xác nhận đơn hàng">
                <div class="receipt-head">
                    <h2>Đơn hàng của bạn</h2>
                    <svg width="64" height="52" viewBox="0 0 64 52" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round">
                        <path fill="var(--color-accent-hover)" d="m12 14 20-9 21 9v23l-21 10-20-10Z"/>
                        <path d="m12 14 20 10 21-10M32 24v23M22 10l20 10v9l5-2v-9L27 7M17 31l8 4M4 21h4M1 28h6"/>
                    </svg>
                </div>
                <div class="receipt-line">Số lượng <strong data-cart-total-qty="plain">{{ $totalQty }} sản phẩm</strong></div>
                <div class="receipt-line">Giao nội thành <strong>Miễn phí</strong></div>
                <div class="cart-checkout-right">
                    @if (!$available)
                        <p class="cart-warn">Hãy bỏ các món đã ngừng bán trước khi xác nhận.</p>
                    @endif

                    <div class="cart-checkout-total" aria-live="polite" aria-atomic="true">
                        <h2 data-cart-total-heading>Tổng tiền {{ App\Cart::display(App\Cart::decimal($total)) }}</h2>
                    </div>

                    @if ($available)
                        <form method="post" action="{{ route('checkout') }}">
                            @csrf
                            <input type="hidden" name="version" value="{{ $version }}">
                            <button class="button cart-checkout-btn">Xác nhận đơn <svg width="22" height="22" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h17m-6-6 6 6-6 6"/></svg></button>
                        </form>
                    @endif
                </div>
            </aside>
        </div>
    @endif

    <section class="suggestions" aria-labelledby="suggestions-title">
        <div class="suggestions-head">
            <h2 id="suggestions-title">Thường mua cùng</h2>
        </div>
        @if ($suggestions === null)
            <div class="suggestion-fallback">
                <p>Tạm thời chưa lấy được gợi ý. Bạn vẫn có thể mua hàng.</p>
                <a class="button button-outline" href="{{ route('cart') }}">Thử lại</a>
            </div>
        @elseif (! $suggestions)
            <p class="muted">Chưa có gợi ý.</p>
        @else
            <div class="suggestions-grid">
                @foreach ($suggestions as $suggestion)
                    <form class="suggestion-card" action="{{ route('cart.add', $suggestion) }}" method="post">
                        @csrf
                        <x-catalog-photo :product="$suggestion" />
                        <div class="suggestion-body">
                            <strong>{{ $suggestion->name }}</strong>
                            <p class="suggestion-price">{{ App\Cart::display($suggestion->unit_price) }}</p>
                            @if (auth()->user()->is_owner && $suggestion->basis_code !== null)
                                <a class="invoice-code-link" href="{{ route('admin.recommendations.show', ['first' => $suggestion->basis_code, 'second' => $suggestion->stock_code]) }}">Xem hóa đơn mua cùng</a>
                            @endif
                            <button class="button button-outline">+ Thêm vào giỏ<span class="sr-only"> {{ $suggestion->name }}</span></button>
                        </div>
                    </form>
                @endforeach
            </div>
        @endif
    </section>
</section>

<dialog id="remove-item" aria-labelledby="remove-question">
    <h2 id="remove-question">Bỏ sản phẩm khỏi giỏ?</h2>
    <p data-remove-name></p>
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
        removeDialog.querySelector('[data-remove-name]').textContent = button.closest('.cart-line').querySelector('.cart-item-name').textContent;
        confirmRemoval.setAttribute('form', button.form.id);
        removeDialog.showModal();
    });
    removeDialog.querySelector('[autofocus]').addEventListener('click', () => removeDialog.close());
</script>
@endsection
