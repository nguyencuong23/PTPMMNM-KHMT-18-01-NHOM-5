<?php

namespace App\Http\Controllers;

use App\Cart;
use App\Models\Product;
use App\Services\Recommender;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function show(int $id)
    {
        return view('product', ['product' => Product::active()->findOrFail($id)]);
    }

    public function add(Request $request, int $id, Recommender $recommender)
    {
        $response = $this->change($request, $id, 'add');
        if ($response->getTargetUrl() === route('products.show', $id) && $request->session()->has('status')) {
            $codes = $request->user()->cartItems()->join('products', 'products.id', '=', 'cart_items.product_id')
                ->where('products.is_active', true)->pluck('products.stock_code')->all();
            $recommender->prefetch($codes);
        }

        return $response;
    }

    public function cart(Request $request, Recommender $recommender)
    {
        $cart = Cart::price($request->user());
        $codes = collect($cart['items'])->pluck('product.stock_code')->filter(fn ($code) => $code !== null)->values();

        return view('cart', $cart + ['suggestions' => $recommender->suggest($codes->all())]);
    }

    public function update(Request $request, int $id)
    {
        $action = $request->validate(['action' => 'required|string|in:plus,minus,remove'])['action'];

        return $this->change($request, $id, $action);
    }

    private function change(Request $request, int $id, string $action)
    {
        return Cart::change($request->user(), function ($items) use ($id, $action) {
            $item = $items->where('product_id', $id)->lockForUpdate()->first();
            if (!$item && $action !== 'add') {
                return redirect()->route('cart')->with('error', 'Sản phẩm không còn trong giỏ. Vui lòng kiểm tra lại.');
            }

            if ($action === 'remove') {
                $item->delete();
            } elseif ($action === 'minus') {
                if ($item->quantity <= 1) {
                    return redirect()->route('cart')->with('error', 'Vui lòng xác nhận trước khi bỏ sản phẩm.');
                }
                $item->decrement('quantity');
            } else {
                if (!Product::active()->whereKey($id)->lockForUpdate()->first()) {
                    return redirect()->route('cart')->with('error', 'Sản phẩm đã ngừng bán. Vui lòng kiểm tra lại giỏ hàng.');
                }
                if ($item?->quantity >= 999) {
                    return back()->with('error', 'Tối đa 999 sản phẩm mỗi loại.');
                }
                if ($item) {
                    $item->increment('quantity');
                } else {
                    $items->create(['product_id' => $id, 'quantity' => 1]);
                }
            }

            return $action === 'add'
                ? back()->with('status', 'Đã thêm sản phẩm vào giỏ.')
                : redirect()->route('cart');
        });
    }
}
