<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('admin.products.index', [
            'products' => $products,
            'statusFilter' => $statusFilter,
            'counts' => [
                'all' => $totalCount,
                'active' => $activeCount,
                'hidden' => $hiddenCount,
            ],
        ]);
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
