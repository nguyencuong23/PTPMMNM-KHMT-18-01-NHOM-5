<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('admin.products.index', [
            'products' => Product::query()->orderByDesc('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form');
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = new Product($request->safe()->only(['stock_code', 'name', 'unit_price']));
        $product->is_active = true;

        try {
            $product->save();
        } catch (UniqueConstraintViolationException $exception) {
            if (Product::where('stock_code', $product->stock_code)->exists()) {
                throw ValidationException::withMessages([
                    'stock_code' => 'Mã hàng đã được sử dụng.',
                ]);
            }

            report($exception);

            return back()->withInput()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Đã thêm sản phẩm thành công.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        try {
            $product->update($request->safe()->only(['name', 'unit_price']));
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Đã cập nhật sản phẩm thành công.');
    }
}
