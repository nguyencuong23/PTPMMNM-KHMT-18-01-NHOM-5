<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\RecentlyViewed;
use App\Models\Sku;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request, RecentlyViewed $recentlyViewed): View|RedirectResponse
    {

        $search = $request->query('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 80) : '';
        $sort = $request->query('sort');
        $sort = is_string($sort) && in_array($sort, ['newest', 'price_asc', 'price_desc'], true) ? $sort : 'newest';
        $maxUnitPrice = (int) ceil((float) (Sku::where('is_active', true)->whereHas('product', fn ($q) => $q->where('is_active', true))->max('unit_price') ?? 0));
        $priceMin = $this->normalizePriceBound($request->query('price_min'), $maxUnitPrice);
        $priceMax = $this->normalizePriceBound($request->query('price_max'), $maxUnitPrice);
        if ($priceMin !== null && $priceMin <= 0) {
            $priceMin = null;
        }
        if ($priceMax !== null && $priceMax >= $maxUnitPrice) {
            $priceMax = null;
        }
        if ($priceMin !== null && $priceMax !== null && $priceMin > $priceMax) {
            [$priceMin, $priceMax] = [$priceMax, $priceMin];
        }
        $priceRange = ($priceMin === null && $priceMax === null) ? $request->query('price') : '';
        $priceRange = is_string($priceRange) && in_array($priceRange, ['under_50', '50_200', 'over_200'], true) ? $priceRange : '';

        $rawCategory = $request->query('category');
        $categorySlug = is_string($rawCategory) ? mb_substr(trim($rawCategory), 0, 120) : '';
        $categories = Category::orderBy('code')->get(['id', 'code', 'name', 'slug']);
        $activeCategory = $categorySlug !== '' ? $categories->firstWhere('slug', $categorySlug) : null;

        $params = array_filter([
            'category' => $activeCategory?->slug,
            'q' => $search !== '' ? $search : null,
            'sort' => $sort !== 'newest' ? $sort : null,
            'price_min' => $priceMin,
            'price_max' => $priceMax,
            'price' => $priceRange !== '' ? $priceRange : null,
        ], fn ($value): bool => $value !== null);
        $rawPage = $request->query('page');
        $parsedPage = $rawPage === null
            ? 1
            : (is_scalar($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false);

        if ($rawPage !== null && ($parsedPage === false || $parsedPage < 1)) {
            return redirect()->route('home', $params);
        }

        $requestedPage = (int) $parsedPage;

        $query = Product::active()->with(['skus', 'category'])->withCount('reviews')->withAvg('reviews', 'rating');
        if ($activeCategory !== null) {
            $query->where('category_id', $activeCategory->id);
        }
        if ($search !== '') {
            $query->matchingSearch($search);
        }

        $offers = function ($q) use ($priceRange, $priceMin, $priceMax) {
            $q->where('is_active', true)->where('unit_price', '>', 0);
            if ($priceMin !== null || $priceMax !== null) {
                if ($priceMin !== null) {
                    $q->where('unit_price', '>=', $priceMin);
                }
                if ($priceMax !== null) {
                    $q->where('unit_price', '<=', $priceMax);
                }

                return;
            }
            match ($priceRange) {
                'under_50' => $q->where('unit_price', '<', 50000),
                '50_200' => $q->whereBetween('unit_price', [50000, 200000]),
                'over_200' => $q->where('unit_price', '>', 200000),
                default => null,
            };
        };
        if ($priceMin !== null || $priceMax !== null || $priceRange !== '') {
            $query->whereHas('skus', $offers);
        }
        if ($sort !== 'newest') {
            $query->withMin(['skus as starting_price' => $offers], 'unit_price')
                ->withExists(['skus as price_available' => $offers])->orderByDesc('price_available')
                ->orderBy('starting_price', $sort === 'price_asc' ? 'asc' : 'desc');
        }
        $query->orderByDesc('id');

        $products = $query
            ->paginate(12)
            ->appends($params);

        if ($requestedPage > $products->lastPage()) {
            if ($products->lastPage() > 1) {
                $params['page'] = $products->lastPage();
            }

            return redirect()->route('home', $params);
        }

        return view('welcome', [
            'products' => $products,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'search' => $search,
            'sort' => $sort,
            'priceRange' => $priceRange,
            'priceMin' => $priceMin,
            'priceMax' => $priceMax,
            'maxUnitPrice' => $maxUnitPrice,
            'recentlyViewed' => $recentlyViewed->products($request, null, 4),
        ]);
    }

    private function normalizePriceBound(mixed $raw, int $maxUnitPrice): ?int
    {
        if ($raw === null || $raw === '' || ! is_scalar($raw) || $maxUnitPrice <= 0) {
            return null;
        }

        $parsed = filter_var($raw, FILTER_VALIDATE_INT);
        if ($parsed === false) {
            return null;
        }

        return max(0, min($maxUnitPrice, $parsed));
    }

    public function suggest(Request $request): JsonResponse
    {
        $rawCodes = $request->query('codes');
        $codes = is_string($rawCodes)
            ? array_slice(array_values(array_unique(array_filter(array_map('trim', explode(',', $rawCodes))))), 0, 6)
            : [];

        $raw = $request->query('q');
        $term = is_string($raw) ? mb_substr(trim($raw), 0, 80) : '';

        if ($codes === [] && $term === '') {
            return response()->json(['query' => '', 'items' => []]);
        }

        $query = Product::active()->with(['skus', 'category']);
        if ($codes !== []) {
            $query->whereIn('stock_code', $codes);
        } else {
            $query->matchingSearch($term)->orderByDesc('id');
        }

        $products = $query->limit(6)->get();

        $items = $products->map(function (Product $product): array {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'stock_code' => $product->stock_code,
                'price' => $product->catalogPrice(),
                'availability' => $product->stockSummary()['label'],
                'url' => route('products.show', $product),
                'image' => asset($product->skus->count() === 1 ? $product->skus->first()->photoPath() : $product->photoPath()),
                'is_essentials' => true,
                'size' => 1,
                'col' => 0,
                'row' => 0,
            ];
        })->values();

        return response()->json([
            'query' => $term,
            'items' => $items,
        ]);
    }
}
