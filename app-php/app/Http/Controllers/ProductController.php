<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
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

    public function edit(Request $request, Product $product): View
    {
        $hasOldInput = $request->session()->hasOldInput();

        return view('admin.products.form', [
            'product' => $product,
            'returnParams' => $hasOldInput
                ? $this->extractListParams(
                    $request->old('return_status'),
                    $request->old('return_group'),
                    $request->old('return_q'),
                    $request->old('return_page'),
                )
                : $this->extractListParams(
                    $request->query('status'),
                    $request->query('group'),
                    $request->query('q'),
                    $request->query('page'),
                ),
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

        $returnParams = $this->extractListParams(
            $request->input('return_status'),
            $request->input('return_group'),
            $request->input('return_q'),
            $request->input('return_page'),
        );

        return redirect()
            ->route('admin.products.index', $returnParams)
            ->with('status', 'Đã cập nhật sản phẩm thành công.');
    }

    /**
     * @return array<string, int|string>
     */
    private function extractListParams(mixed $status, mixed $group, mixed $search, mixed $page): array
    {
        $params = [];

        if (in_array($status, ['active', 'hidden'], true)) {
            $params['status'] = (string) $status;
        }
        if (is_string($group)) {
            $normalizedGroup = strtoupper(trim($group));
            if (preg_match('/^[A-Z0-9]+$/', $normalizedGroup) === 1) {
                $params['group'] = $normalizedGroup;
            }
        }
        if (is_string($search) && trim($search) !== '') {
            $params['q'] = trim($search);
        }
        $parsedPage = is_scalar($page) ? filter_var($page, FILTER_VALIDATE_INT) : false;
        if ($parsedPage !== false && $parsedPage > 1) {
            $params['page'] = $parsedPage;
        }

        return $params;
    }
}
