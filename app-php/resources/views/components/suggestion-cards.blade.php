@props(['suggestions'])
@foreach ($suggestions as $suggestion)
    <form class="suggestion-card" action="{{ route('cart.add', $suggestion) }}" method="post">
        @csrf
        <x-catalog-photo :product="$suggestion" />
        <div class="suggestion-body">
            <strong>{{ $suggestion->name }}</strong>
            <p class="suggestion-price">{{ $suggestion->catalogPrice() }}</p>
            @if (auth()->user()->is_owner && $suggestion->basis_code !== null)
                <a class="invoice-code-link" href="{{ route('admin.recommendations.show', ['first' => $suggestion->basis_code, 'second' => $suggestion->stock_code]) }}">Xem hóa đơn mua cùng</a>
            @endif
            @if ($suggestion->skus->count() === 1 && $suggestion->skus->first()->sellable())
                <input type="hidden" name="sku_id" value="{{ $suggestion->skus->first()->id }}">
                <input type="hidden" name="quoted_price" value="{{ $suggestion->skus->first()->unit_price }}">
                <button class="button button-outline">+ Thêm vào giỏ<span class="sr-only"> {{ $suggestion->name }}</span></button>
            @else
                <a class="button button-outline" href="{{ route('products.show', $suggestion) }}">Xem quy cách</a>
            @endif
        </div>
    </form>
@endforeach
