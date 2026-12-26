<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class RecentlyViewed
{
    public const SESSION_KEY = 'recently_viewed_products';

    public const MAX_ITEMS = 8;

    public function record(Request $request, int $productId): void
    {
        $ids = $this->ids($request);
        $ids = array_values(array_filter($ids, fn (int $id): bool => $id !== $productId));
        array_unshift($ids, $productId);
        $ids = array_slice($ids, 0, self::MAX_ITEMS);

        $request->session()->put(self::SESSION_KEY, $ids);
    }

    /**
     * @return list<int>
     */
    public function ids(Request $request): array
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

    /**
     * @return Collection<int, Product>
     */
    public function products(Request $request, ?int $excludeProductId = null, int $limit = 8): Collection
    {
        $ids = $this->ids($request);
        if ($excludeProductId !== null) {
            $ids = array_values(array_filter($ids, fn (int $id): bool => $id !== $excludeProductId));
        }

        if ($ids === []) {
            return new Collection;
        }

        $ids = array_slice($ids, 0, $limit);
        $order = array_flip($ids);

        $found = Product::active()
            ->with(['skus', 'category'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Product $product): int => $order[$product->id] ?? PHP_INT_MAX)
            ->values();

        return $found;
    }

    public function clear(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }
}
