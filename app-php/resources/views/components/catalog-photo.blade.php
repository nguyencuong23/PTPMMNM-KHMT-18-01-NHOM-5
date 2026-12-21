@props(['product', 'sku' => null, 'loading' => 'lazy'])
<span class="catalog-photo">
    <img
        src="{{ asset($sku?->photoPath() ?? $product->photoPath()) }}"
        alt="{{ $product->displayName() }}"
        loading="{{ $loading }}"
        style="width:100%; height:100%; object-fit:cover; position:static; transform:none"
    >
</span>
