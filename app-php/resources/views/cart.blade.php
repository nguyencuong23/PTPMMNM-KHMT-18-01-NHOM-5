@extends('layouts.owner')
@section('title', 'Giỏ hàng')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
    <link rel="stylesheet" href="{{ asset('cart.css') }}?v={{ filemtime(public_path('cart.css')) }}">
@endpush
@section('content')
<section class="wrap cart-page">
    <header class="cart-heading">
        <div>
            <h1>Giỏ hàng của bạn</h1>
            @if ($items)
                <p class="muted">{{ array_sum(array_column($items, 'quantity')) }} sản phẩm đang chờ xác nhận</p>
            @endif
        </div>
        @if ($items)
            <a class="button button-outline" href="{{ route('home') }}#san-pham">← Tiếp tục mua hàng</a>
        @endif
    </header>

    @if (!$items)
        <div class="empty-basket">
            <img src="{{ asset('images/basket.svg') }}" width="200" height="150" alt="">
            <h2>Giỏ hàng đang trống.</h2>
            <p class="muted">Hãy khám phá các món đồ thiết yếu đang bán và thêm vào giỏ nhé.</p>
            <a class="button" href="{{ route('home') }}#san-pham">Mua sắm ngay</a>
        </div>
    @else
        <div class="cart-panel">
            <div class="cart-list-card">
                <div class="cart-table-head" aria-hidden="true">
                    <span>Sản phẩm</span>
                    <span>Số lượng</span>
                    <span>Thành tiền</span>
                </div>
                <ul class="cart-lines">
                    @foreach ($items as $item)
                        @php($product = $item['product'])
                        <li class="cart-line">
                            <div class="cart-info">
                                @if ($product)
                                    <x-catalog-photo :product="$product" />
                                @endif
                                <div>
                                    <strong>{{ $product?->name ?? 'Sản phẩm đã ngừng bán' }}</strong>
                                    @if ($product)
                                        <p class="muted">{{ App\Cart::display($product->unit_price) }} / sản phẩm</p>
                                    @endif
                                </div>
                            </div>
                            <form class="cart-stepper" id="quantity-{{ $item['id'] }}" method="post" action="{{ route('cart.update', $item['id']) }}">
                                @csrf @method('PATCH')
                                @if ($item['quantity'] === 1)
                                    <button type="button" class="button button-outline" data-confirm-remove aria-haspopup="dialog" aria-label="Giảm số lượng">−</button>
                                @else
                                    <button class="button button-outline" name="action" value="minus" aria-label="Giảm số lượng">−</button>
                                @endif
                                <strong>{{ $item['quantity'] }}</strong>
                                @if ($product)
                                    <button class="button button-outline" name="action" value="plus" aria-label="Tăng số lượng">+</button>
                                @endif
                                <button type="button" class="button button-outline" data-confirm-remove aria-haspopup="dialog">Xóa</button>
                            </form>
                            @if ($product)
                                <strong class="cart-subtotal">{{ App\Cart::display(App\Cart::decimal($item['subtotal'])) }}</strong>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            <aside class="cart-footer" aria-label="Tóm tắt đơn hàng">
                <div class="receipt-heading">
                    <strong>Tóm tắt đơn hàng</strong>
                    <img src="{{ asset('images/basket.svg') }}" width="64" height="48" alt="">
                </div>
                <div class="cart-summary-rows">
                    <p><span>Số lượng</span><strong>{{ array_sum(array_column($items, 'quantity')) }} sản phẩm</strong></p>
                    <p><span>Vận chuyển</span><strong class="cart-free-ship">Miễn phí</strong></p>
                </div>
                <div class="cart-total-row">
                    <span>Tổng thanh toán</span>
                    <h2>{{ App\Cart::display(App\Cart::decimal($total)) }}</h2>
                </div>
                @if (!$available)
                    <p class="cart-warn">Hãy bỏ các món đã ngừng bán trước khi xác nhận.</p>
                @endif
                @if ($available)
                    <form method="post" action="{{ route('checkout') }}">
                        @csrf
                        <input type="hidden" name="version" value="{{ $version }}">
                        <button class="button">Xác nhận đơn</button>
                    </form>
                @endif
            </aside>
        </div>
    @endif

    <section class="suggestions" aria-labelledby="suggestions-title">
        <div class="suggestions-head">
            <h2 id="suggestions-title">Thường mua cùng</h2>
            <span class="muted">Gợi ý dựa trên các hóa đơn mua kèm thực tế</span>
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
    <strong id="remove-question">Bạn có chắc chắn muốn bỏ sản phẩm này?</strong>
    <div class="confirm-bar">
        <button type="button" class="button button-outline" autofocus>Không</button>
        <button type="submit" class="button" name="action" value="remove">Đồng ý</button>
    </div>
</dialog>
<script>
    const removeDialog = document.getElementById('remove-item');
    const confirmRemoval = removeDialog.querySelector('[value="remove"]');
    document.querySelectorAll('[data-confirm-remove]').forEach(button => {
        button.addEventListener('click', () => {
            confirmRemoval.setAttribute('form', button.form.id);
            removeDialog.showModal();
        });
    });
    removeDialog.querySelector('[autofocus]').addEventListener('click', () => removeDialog.close());
</script>
@endsection
