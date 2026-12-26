<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompareController extends Controller
{
    public const SESSION_KEY = 'compare_products';

    public const MAX_ITEMS = 3;

    /**
     * @return list<int>
     */
    public static function ids(Request $request): array
    {
        $raw = $request->session()->get(self::SESSION_KEY, []);
        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $value) {
            if (is_int($value) || (is_string($value) && ctype_digit($value))) {
                $id = (int) $value;
                if ($id > 0 && ! in_array($id, $ids, true)) {
                    $ids[] = $id;
                }
            }
        }

        return array_slice($ids, 0, self::MAX_ITEMS);
    }

    public function index(Request $request): View
    {
        $ids = self::ids($request);
        $products = collect();

        if ($ids !== []) {
            $order = array_flip($ids);
            $products = Product::active()
                ->with(['skus', 'category'])
                ->withCount('reviews')
                ->withAvg('reviews', 'rating')
                ->whereIn('id', $ids)
                ->get()
                ->sortBy(fn (Product $product): int => $order[$product->id] ?? PHP_INT_MAX)
                ->values();

            $activeIds = $products->pluck('id')->map(fn ($id): int => (int) $id)->all();
            if ($activeIds !== $ids) {
                $request->session()->put(self::SESSION_KEY, $activeIds);
            }
        }

        return view('compare', [
            'products' => $products,
            'maxItems' => self::MAX_ITEMS,
        ]);
    }

    public function toggle(Request $request, int $id): RedirectResponse
    {
        $ids = self::ids($request);

        if (in_array($id, $ids, true)) {
            $remaining = array_values(array_filter($ids, fn (int $item): bool => $item !== $id));
            $request->session()->put(self::SESSION_KEY, $remaining);

            return back()->with('status', 'Đã bỏ sản phẩm khỏi danh sách so sánh.');
        }

        $product = Product::active()->find($id);
        if (! $product) {
            return back()->with('error', 'Sản phẩm không tồn tại hoặc đã ngừng bán.');
        }

        if (count($ids) >= self::MAX_ITEMS) {
            return back()->with('error', 'Chỉ có thể so sánh tối đa '.self::MAX_ITEMS.' sản phẩm cùng lúc.');
        }

        $ids[] = $product->id;
        $request->session()->put(self::SESSION_KEY, $ids);

        return back()->with('status', 'Đã thêm "'.$product->name.'" vào danh sách so sánh ('.count($ids).'/'.self::MAX_ITEMS.').');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $ids = self::ids($request);
        $remaining = array_values(array_filter($ids, fn (int $item): bool => $item !== $id));
        $request->session()->put(self::SESSION_KEY, $remaining);

        return redirect()->route('compare.index')->with('status', 'Đã bỏ sản phẩm khỏi bảng so sánh.');
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return back()->with('status', 'Đã xóa danh sách so sánh.');
    }
}
