@props(['item'])
@php($orderedProduct = new App\Models\Product(['name' => $item->product_name]))
<div class="purchased-product">
    <x-catalog-photo :product="$item->product ?? $orderedProduct" />
    <strong>{{ $orderedProduct->displayName() }}</strong>
</div>
