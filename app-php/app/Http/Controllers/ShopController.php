<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function show(int $id)
    {
        return view('product', ['product' => Product::active()->findOrFail($id)]);
    }

    public function add(Request $request, int $id)
    {
        $product = Product::active()->findOrFail($id);
        $key = "cart.$product->id";
        if ($request->session()->get($key, 0) >= 999) {
            return back()->with('error', 'Tối đa 999 sản phẩm mỗi loại.');
        }
        $request->session()->increment($key);

        // Giữ khách ở đúng màn hình sản phẩm sau khi thêm. Số lượng trên
        // thanh điều hướng và thông báo xác nhận sẽ được cập nhật qua session.
        return back()->with('status', 'Đã thêm sản phẩm vào giỏ.');
    }

    public function cart(Request $request)
    {
        return view('cart', \App\Cart::price($request->session()->get('cart', [])));
    }

    public function update(Request $request, int $id)
    {
        $action = $request->validate(['action' => 'required|in:plus,minus,remove'])['action'];
        $key = "cart.$id";
        $quantity = $request->session()->get($key);
        abort_if(!$quantity, 404);
        if ($action === 'remove' && $quantity === 1) {
            $request->session()->forget($key);
        } elseif ($action === 'remove' || ($action === 'minus' && $quantity === 1)) {
            return redirect()->route('cart')->with('error', 'Vui lòng kiểm tra số lượng và xác nhận lại.');
        } elseif ($action === 'minus') {
            $request->session()->decrement($key);
        } else {
            Product::active()->findOrFail($id);
            if ($quantity >= 999) {
                return back()->with('error', 'Tối đa 999 sản phẩm mỗi loại.');
            }
            $request->session()->increment($key);
        }

        return redirect()->route('cart');
    }
}
