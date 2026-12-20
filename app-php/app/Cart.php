<?php

namespace App;

use App\Models\Product;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class Cart
{
    public static function change(User $user, Closure $operation)
    {
        return DB::transaction(function () use ($user, $operation) {
            // Serialize changes even when the first item has no row to lock yet.
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            return $operation($user->cartItems());
        }, 3);
    }

    public static function price(User $user, bool $lock = false): array
    {
        $rows = $user->cartItems();
        $cart = ($lock ? $rows->lockForUpdate() : $rows)->pluck('quantity', 'product_id')->all();
        $query = Product::active()->whereKey(array_keys($cart));
        $products = ($lock ? $query->lockForUpdate() : $query)->get()->keyBy('id');
        $items = [];
        $total = 0;
        $available = $cart !== [];
        $snapshot = [];
        foreach ($cart as $id => $quantity) {
            $product = $products->get($id);
            $price = $product ? (int) str_replace('.', '', $product->unit_price) : 0;
            if ($price <= 0 || $quantity < 1 || $quantity > 999 || $quantity > $product->stock_quantity) {
                $available = false;
            }
            $snapshot[$id] = [$quantity, $price, $product?->name];
            $subtotal = $quantity * $price;
            $total += $subtotal;
            $items[] = compact('id', 'product', 'quantity', 'subtotal');
        }

        ksort($snapshot);
        $version = hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));

        return compact('items', 'total', 'available', 'version');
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
