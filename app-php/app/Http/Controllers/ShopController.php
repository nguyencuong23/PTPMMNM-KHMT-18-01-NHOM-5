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

        return back()->with('status', 'Đã thêm sản phẩm vào giỏ.');
    }
}
