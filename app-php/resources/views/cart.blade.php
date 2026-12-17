@extends('layouts.owner')
@section('title', 'Giỏ hàng')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
@endpush
@section('content')
<section class="wrap storefront cart-page">
    <header class="cart-heading">
        <h1>Giỏ hàng</h1>
        <a href="{{ route('home') }}#san-pham">← Tiếp tục mua hàng</a>
    </header>
    <div class="cart-panel">
    <ul class="cart-lines">
        @forelse ($items as $item)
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
        @empty
            <li>Giỏ hàng đang trống.</li>
        @endforelse
    </ul>
    <div class="cart-footer">
    <h2>Tổng tiền {{ App\Cart::display(App\Cart::decimal($total)) }}</h2>
    @if ($items && !$available)<p>Hãy bỏ các món đã ngừng bán trước khi xác nhận.</p>@endif
    @if ($available)
        <form method="post" action="{{ route('checkout') }}">
            @csrf
            <button class="button">Xác nhận đơn</button>
        </form>
    @endif
    </div>
    </div>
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
