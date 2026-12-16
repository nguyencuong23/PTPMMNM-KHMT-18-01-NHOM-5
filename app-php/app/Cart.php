<?php

namespace App;

use App\Models\Product;

class Cart
{
    public static function price(array $cart, bool $lock = false): array
    {
        $query = Product::active()->whereKey(array_keys($cart));
        $products = ($lock ? $query->lockForUpdate() : $query)->get()->keyBy('id');
        $items = [];
        $total = 0;
        foreach ($cart as $id => $quantity) {
            $product = $products->get($id);
            $price = $product ? (int) str_replace('.', '', $product->unit_price) : 0;
            $subtotal = $quantity * $price;
            $total += $subtotal;
            $items[] = compact('id', 'product', 'quantity', 'subtotal');
        }

        return ['items' => $items, 'total' => $total, 'available' => $cart && count($cart) === $products->count()];
    }

    public static function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.sprintf('%02d', $cents % 100);
    }

    public static function display(string $amount): string
    {
        return number_format((float) $amount, floor((float) $amount) === (float) $amount ? 0 : 2, ',', '.').' đ';
    }
}
