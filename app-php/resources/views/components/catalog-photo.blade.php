@props(['product', 'loading' => 'lazy'])
@php
    $tile = $product->catalogTile();
    $sheet = $tile < 16 ? 0 : ($tile < 41 ? 1 : 2);
    $size = $sheet === 0 ? 4 : 5;
    $index = $tile - [0, 16, 41][$sheet];
@endphp
<span class="catalog-photo">
    @if (in_array($product->name, ['Kem đánh răng', 'Kem đánh răng thượng hạng', 'Bàn chải đánh răng', 'Bàn chải'], true))
        <img src="{{ asset('images/essentials.jpg') }}" alt="Bàn chải và kem đánh răng" loading="{{ $loading }}" style="width:100%; height:100%; object-fit:cover">
    @else
        <img src="{{ asset("images/catalog-$sheet.webp") }}" loading="{{ $loading }}" alt="Ảnh minh họa"
         style="width: {{ $size * 100 }}%; left: -{{ ($index % $size) * 100 }}%; top: -{{ intdiv($index, $size) * 100 }}%">
    @endif
</span>
