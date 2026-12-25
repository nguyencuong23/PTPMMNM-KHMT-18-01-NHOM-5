<div class="mp-mini-cart-head">
    <strong>Sản phẩm mới thêm</strong>
    @if ($cartCount > 0)
        <span class="mp-mini-cart-count">{{ $cartCount }} sản phẩm</span>
    @endif
</div>

@guest
    <div class="mp-mini-cart-empty">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 3h3l3 13h11l3-10H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/>
        </svg>
        <p>Đăng nhập để xem giỏ hàng và lưu sản phẩm của bạn.</p>
        <a class="button mp-mini-cart-cta" href="{{ route('login') }}">Đăng nhập</a>
    </div>
@elseif ($miniCartItems->isEmpty())
    <div class="mp-mini-cart-empty">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 3h3l3 13h11l3-10H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/>
        </svg>
        <p>Chưa có sản phẩm nào trong giỏ hàng.</p>
        <a class="button mp-mini-cart-cta" href="{{ route('home') }}#san-pham">Mua sắm ngay</a>
    </div>
@else
    <ul class="mp-mini-cart-list">
        @foreach ($miniCartItems->take(5) as $miniItem)
            @php
                $miniProduct = $miniItem->product;
            @endphp
            <li data-mini-line="{{ $miniItem->id }}">
                <a class="mp-mini-cart-item" href="{{ $miniProduct ? route('products.show', $miniProduct) : route('cart') }}">
                    <span class="mp-suggest-thumb" aria-hidden="true">
                        @if ($miniProduct)
                            <img src="{{ asset($miniItem->sku?->photoPath() ?? $miniProduct->photoPath()) }}" alt="" style="width:100%;height:100%;object-fit:cover;position:static">
                        @endif
                    </span>
                    <span class="mp-mini-cart-meta">
                        <strong class="mp-mini-cart-name">{{ $miniProduct?->name ?? 'Sản phẩm đã ngừng bán' }}</strong>
                        <span class="mp-mini-cart-qty">{{ $miniItem->sku?->label ?: $miniItem->sku?->code }} · × {{ $miniItem->quantity }}</span>
                    </span>
                    <span class="mp-mini-cart-price">{{ $miniItem->formattedLineTotal() }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="mp-mini-cart-foot">
        <div class="mp-mini-cart-total">
            @php($miniCartLineCount = request()->routeIs('cart') ? $page->total() : $miniCartItems->count())
            @if ($miniCartLineCount > 5)
                <span class="mp-mini-cart-more">Còn {{ $miniCartLineCount - 5 }} sản phẩm khác</span>
            @else
                <span class="mp-mini-cart-more">Tạm tính</span>
            @endif
            <strong>{{ \App\Models\InvoiceItem::formatMoney($miniCartTotal) }} VNĐ</strong>
        </div>
        <a class="button mp-mini-cart-cta" href="{{ route('cart') }}">Xem giỏ hàng</a>
    </div>
@endguest
