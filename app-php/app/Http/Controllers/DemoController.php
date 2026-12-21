<?php

namespace App\Http\Controllers;

use App\Models\InvoiceItem;
use App\Models\Product;
use App\Services\Recommender;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class DemoController extends Controller
{
    private function catalog(): Builder
    {
        return Product::active()->whereHas('skus', fn ($sku) => $sku
            ->where('is_active', true)->where('stock', '>', 0)->where('unit_price', '>', 0));
    }

    public function products(): JsonResponse
    {
        return response()->json($this->catalog()->get(['id', 'stock_code', 'name'])
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'stock_code' => $product->stock_code,
                'name' => $product->displayName(),
            ])->sortBy('name')->values());
    }

    public function suggestions(int $id, Recommender $recommender): JsonResponse
    {
        $source = $this->catalog()->findOrFail($id);
        $products = $recommender->suggest([$source->stock_code]);
        abort_if($products === null, 503);

        $items = [];
        foreach ($products as $product) {
            $pair = $recommender->detail($source->stock_code, $product->stock_code);
            abort_unless($pair, 503);
            $prices = $product->skus->filter(fn ($sku) => $sku->sellable())->pluck('unit_price');
            $items[] = [
                'name' => $product->displayName(),
                'stock_code' => $product->stock_code,
                'price' => ($prices->min() != $prices->max() ? 'Từ ' : '').InvoiceItem::formatMoney($prices->min()).' đ',
                'together' => count($pair['invoices']),
                'total' => $pair['first_total'],
            ];
        }

        return response()->json($items);
    }
}
