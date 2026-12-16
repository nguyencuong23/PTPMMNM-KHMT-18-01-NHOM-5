@props(['item'])
@php($name = App\Models\Product::originalOrderName($item->product_name, $item->product))
<div class="purchased-product">
    <x-catalog-photo :product="$item->product ?? new App\Models\Product(['name' => $name])" />
    <strong>{{ $name }}</strong>
</div>
