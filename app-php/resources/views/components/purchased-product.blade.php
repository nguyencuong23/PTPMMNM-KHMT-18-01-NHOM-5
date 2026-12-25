@props(['item'])
@php($name = $item->product_name)
<div class="purchased-product">
    <x-catalog-photo :product="$item->product ?? new App\Models\Product(['name' => $item->product_name])" />
    <strong>{{ $name }}</strong>
</div>
