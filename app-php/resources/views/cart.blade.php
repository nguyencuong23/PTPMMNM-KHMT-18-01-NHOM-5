@extends('layouts.owner')
@section('title', 'Giỏ hàng')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
    <link rel="stylesheet" href="{{ asset('cart.css') }}?v={{ filemtime(public_path('cart.css')) }}">
@endpush
@section('content')
<section class="wrap storefront cart-page">
    <header class="cart-heading">
        <h1>Giỏ hàng</h1>
        @if ($items)
            <a href="{{ route('home') }}#san-pham">← Tiếp tục mua hàng</a>
        @endif
    </header>
    @if (!$items)
        <div class="empty-basket">
            <img src="{{ asset('images/basket.svg') }}" width="220" height="166" alt="">
            <h2>Giỏ hàng đang trống.</h2>
            <a class="button" href="{{ route('home') }}#san-pham">Tiếp tục mua hàng</a>
        </div>
    @else
        <div class="cart-panel">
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
                                @if ($product)<p class="muted">{{ App\Cart::display($product->unit_price) }} / sản phẩm</p>@endif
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
                        @if ($product)<strong class="cart-subtotal">{{ App\Cart::display(App\Cart::decimal($item['subtotal'])) }}</strong>@endif
                    </li>
                @endforeach
            </ul>
            <div class="cart-footer">
                <div class="receipt-heading">
                    <strong>Đơn hàng của bạn</strong>
                    <img src="{{ asset('images/basket.svg') }}" width="88" height="66" alt="">
                </div>
                <p>Số lượng <strong>{{ array_sum(array_column($items, 'quantity')) }} sản phẩm</strong></p>
                <h2>Tổng tiền {{ App\Cart::display(App\Cart::decimal($total)) }}</h2>
                @if (!$available)<p>Hãy bỏ các món đã ngừng bán trước khi xác nhận.</p>@endif
                @if ($available)
                    <form method="post" action="{{ route('checkout') }}">
                        @csrf
                        <input type="hidden" name="version" value="{{ $version }}">
                        <button class="button">Xác nhận đơn</button>
                    </form>
                @endif
            </div>
        </div>
    @endif
    <section class="suggestions" aria-labelledby="suggestions-title">
        <h2 id="suggestions-title">Thường mua cùng</h2>
        @if ($suggestions === null)
            <div class="suggestion">
                <p>Tạm thời chưa lấy được gợi ý. Bạn vẫn có thể mua hàng.</p>
                <a class="button button-outline" href="{{ route('cart') }}">Thử lại</a>
            </div>
        @elseif (! $suggestions)
            <p class="muted">Chưa có gợi ý.</p>
        @else
            @foreach ($suggestions as $suggestion)
                <form class="suggestion" action="{{ route('cart.add', $suggestion) }}" method="post">
                    @csrf
                    <div class="cart-info">
                        <x-catalog-photo :product="$suggestion" />
                        <div>
                            <strong>{{ $suggestion->name }}</strong>
                            <p>{{ App\Cart::display($suggestion->unit_price) }}</p>
                            @if (auth()->user()->is_owner && $suggestion->basis_code !== null)
                                <a class="invoice-code-link" href="{{ route('admin.recommendations.show', ['first' => $suggestion->basis_code, 'second' => $suggestion->stock_code]) }}">Xem hóa đơn mua cùng</a>
                            @endif
                        </div>
                    </div>
                    <button class="button button-outline">Thêm vào giỏ<span class="sr-only"> {{ $suggestion->name }}</span></button>
                </form>
            @endforeach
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
