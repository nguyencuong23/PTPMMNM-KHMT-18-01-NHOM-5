@extends('layouts.owner')
@section('title', 'Giỏ hàng')
@section('content')
<section class="wrap storefront">
    <h1>Giỏ hàng</h1>
    <a href="{{ route('home') }}#san-pham">← Tiếp tục mua hàng</a>
    <ul class="product-list">
        @forelse ($items as $item)
            @php($product = $item['product'])
            <li style="flex-wrap:wrap;gap:1rem">
                <div><strong>{{ $product?->name ?? 'Sản phẩm đã ngừng bán' }}</strong>
                    @if ($product)<p>{{ $product->formattedUnitPrice() }} đ / sản phẩm</p>@endif
                </div>
                <form method="post" action="{{ route('cart.update', $item['id']) }}">
                    @csrf @method('PATCH')
                    @if ($product)
                        <button class="button button-outline" name="action" value="minus" aria-label="Giảm số lượng">−</button>
                        <strong>{{ $item['quantity'] }}</strong>
                        <button class="button button-outline" name="action" value="plus" aria-label="Tăng số lượng">+</button>
                    @endif
                    <button class="button button-outline" name="action" value="remove">Bỏ món</button>
                </form>
                @if ($product)<strong>{{ App\Cart::display(App\Cart::decimal($item['subtotal'])) }}</strong>@endif
            </li>
        @empty
            <li>Giỏ hàng đang trống.</li>
        @endforelse
    </ul>
    <h2>Tổng tiền {{ App\Cart::display(App\Cart::decimal($total)) }}</h2>
    @if ($items && !$available)<p>Hãy bỏ các món đã ngừng bán trước khi xác nhận.</p>@endif
    @if ($available)
        <form method="post" action="{{ route('checkout') }}">
            @csrf
            <button class="button">Xác nhận đơn</button>
        </form>
    @endif
    <form action="{{ route('orders.lookup') }}" method="get" class="collection">
        <div class="field">
            <label for="code">Tra cứu đơn hàng</label>
            <input id="code" name="code" placeholder="Nhập mã DH-…" maxlength="32" required>
        </div>
        <button class="button">Xem đơn hàng</button>
    </form>
</section>
@endsection
