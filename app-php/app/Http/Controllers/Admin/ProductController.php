<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->query('status');
        if (! in_array($statusFilter, ['active', 'hidden'], true)) {
            $statusFilter = 'all';
        }

        $query = Product::query();

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'hidden') {
            $query->where('is_active', false);
        }

        $products = $query
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $summary = Product::query()
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) as active')
            ->first();

        $totalCount = (int) ($summary->total ?? 0);
        $activeCount = (int) ($summary->active ?? 0);
        $hiddenCount = $totalCount - $activeCount;

        $drawerMode = null;
        $drawerProduct = null;

        if ($request->session()->has('errors') || $request->session()->has('error')) {
            $oldMode = old('_form_mode');
            if ($oldMode === 'create') {
                $drawerMode = 'create';
            } elseif ($oldMode === 'edit') {
                $editingId = old('_editing_product_id');
                $drawerProduct = is_numeric($editingId) ? Product::find((int) $editingId) : null;
                if ($drawerProduct !== null) {
                    $drawerMode = 'edit';
                }
            }
        }

        return view('admin.products.index', [
            'products' => $products,
            'statusFilter' => $statusFilter,
            'counts' => [
                'all' => $totalCount,
                'active' => $activeCount,
                'hidden' => $hiddenCount,
            ],
            'stallGroups' => Product::stallGroupsFromDatabase(),
            'drawerMode' => $drawerMode,
            'drawerProduct' => $drawerProduct,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => null,
            'totalCount' => Product::count(),
            'stallGroups' => Product::stallGroupsFromDatabase(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $existingPrefixes = array_keys(Product::stallGroupsFromDatabase());
        $allowedStalls = array_merge($existingPrefixes, ['__new__']);

        $productRequest = ProductRequest::createFrom($request);
        $baseRules = $productRequest->rules();

        $rules = [
            'stall' => ['bail', 'required', 'string', Rule::in($allowedStalls)],
            'name' => $baseRules['name'],
            'unit_price' => $baseRules['unit_price'],
        ];

        if ($request->input('stall') === '__new__') {
            $rules['new_stall'] = ['bail', 'required', 'string', 'max:16', 'regex:/^[A-Za-z0-9]+$/'];
        }

        $messages = array_merge($productRequest->messages(), [
            'stall.required' => 'Chọn nhóm mã (gian hàng) cho sản phẩm.',
            'stall.in' => 'Nhóm mã không tồn tại trong dữ liệu cửa hàng.',
            'new_stall.required' => 'Nhập tiền tố nhóm mã mới (ví dụ: BC, KDR, XP).',
            'new_stall.*' => 'Tiền tố nhóm mã tối đa 16 ký tự, chỉ dùng chữ cái không dấu và chữ số.',
        ]);

        $validated = Validator::make($request->all(), $rules, $messages)->validate();

        $targetPrefix = $validated['stall'] === '__new__'
            ? strtoupper(trim($validated['new_stall']))
            : $validated['stall'];

        $product = null;

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $stockCode = Product::nextStockCodeForPrefix($targetPrefix);

            try {
                $product = Product::create([
                    'stock_code' => $stockCode,
                    'name' => $validated['name'],
                    'unit_price' => $validated['unit_price'],
                ]);
                break;
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 2) {
                    report($exception);

                    return back()
                        ->withInput()
                        ->with('error', 'Không thể cấp mã sản phẩm mới. Vui lòng thử lại.');
                }
            } catch (Throwable $exception) {
                report($exception);

                return back()
                    ->withInput()
                    ->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
            }
        }

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Đã thêm sản phẩm ('.$product->stock_code.') thành công.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'totalCount' => Product::count(),
            'stallGroups' => Product::stallGroupsFromDatabase(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        try {
            $product->update($request->safe()->only(['name', 'unit_price']));
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Đã cập nhật sản phẩm thành công.');
    }

    public function hide(Product $product): RedirectResponse
    {
        if (! $product->is_active) {
            return redirect()
                ->route('admin.products.index')
                ->with('status', 'Sản phẩm đã ở trạng thái Đã ẩn.');
        }

        try {
            $product->update(['is_active' => false]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Đã ẩn sản phẩm "'.$product->name.'".');
    }

    public function unhide(Product $product): RedirectResponse
    {
        if ($product->is_active) {
            return redirect()
                ->route('admin.products.index')
                ->with('status', 'Sản phẩm đã ở trạng thái Đang bán.');
        }

        try {
            $product->update(['is_active' => true]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Đã bỏ ẩn sản phẩm "'.$product->name.'".');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $productName = $product->name;

        try {
            $product->delete();
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23503'], true)) {
                return back()->with('error', 'Không thể xóa sản phẩm đã có trong hóa đơn. Hãy dùng nút Ẩn thay thế.');
            }

            report($exception);

            return back()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Đã xóa sản phẩm "'.$productName.'".');
    }
}
