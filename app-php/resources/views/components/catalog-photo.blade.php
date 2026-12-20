@props(['product', 'loading' => 'lazy'])
<span class="catalog-photo">
    <img
        src="{{ asset($product->photoPath()) }}"
        alt="{{ $product->name }}"
        loading="{{ $loading }}"
        style="width:100%; height:100%; object-fit:cover; position:static; transform:none"
    >
</span>
