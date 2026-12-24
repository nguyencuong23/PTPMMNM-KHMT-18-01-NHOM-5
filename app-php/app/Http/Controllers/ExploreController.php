<?php

namespace App\Http\Controllers;

use App\Models\Sku;
use App\Services\Recommender;
use Illuminate\Support\Collection;

class ExploreController extends Controller
{
    private function mappedSkus(): Collection
    {
        $codes = [];
        foreach (config('living', []) as $mapping) {
            foreach (array_keys($mapping) as $code) {
                $codes[] = (string) $code;
            }
        }

        return Sku::query()->whereIn('code', $codes)->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->active())
            ->with(['product.category', 'product.skus' => fn ($query) => $query->where('is_active', true)->orderBy('id')])
            ->get()->keyBy('code');
    }

    public function index()
    {
        $mapped = $this->mappedSkus();
        $items = [];
        foreach (config('living', []) as $room => $mapping) {
            $index = 0;
            foreach ($mapping as $code => $kind) {
                $anchor = $index++;
                $sku = $mapped->get($code);
                if (!$sku) {
                    continue;
                }
                $product = $sku->product;
                $items[] = [
                    'room' => $room, 'index' => $anchor, 'kind' => $kind,
                    'code' => (string) $sku->code, 'name' => $product->name,
                    'price' => (float) $sku->unit_price, 'priceLabel' => $sku->formattedUnitPrice(), 'image' => asset($sku->photoPath()),
                    'imageVerified' => (bool) $sku->photo_path,
                    'url' => route('products.show', $product), 'productId' => $product->id,
                    'productCode' => $product->stock_code, 'skuId' => $sku->id,
                    'stock' => $sku->stock, 'stockLabel' => $sku->stockSummary()['label'], 'canBuy' => $sku->sellable(),
                    'addUrl' => route('cart.add', $product), 'relatedUrl' => route('explore.related', $product->id),
                    'skus' => $product->skus->map(fn ($choice) => [
                        'id' => $choice->id, 'code' => (string) $choice->code, 'label' => $choice->label, 'unit' => $choice->unit, 'attributes' => $choice->attributes_json,
                        'stock' => $choice->stock, 'stockLabel' => $choice->stockSummary()['label'], 'canBuy' => $choice->sellable(),
                        'price' => $choice->unit_price, 'priceLabel' => $choice->formattedUnitPrice(),
                        'image' => asset($choice->photo_path ?: $product->photoPath()), 'imageVerified' => (bool) $choice->photo_path,
                    ])->values()->all(),
                ];
            }
        }
        return view('explore-3d', compact('items'));
    }

    public function related(int $id, Recommender $recommender)
    {
        $scene = $this->mappedSkus();
        $source = $scene->firstWhere('product_id', $id);
        abort_unless($source, 404);
        $suggested = $recommender->suggest([(string) $source->product->stock_code]);
        $items = [];
        foreach ($suggested ?? [] as $product) {
            $placed = $scene->firstWhere('product_id', $product->id);
            if ($placed ? !$placed->sellable() : !$product->skus->contains(fn (Sku $sku) => $sku->sellable())) {
                continue;
            }
            $items[] = [
                'name' => $product->name, 'url' => route('products.show', $product),
                'code' => $placed?->code,
            ];
        }
        return response()->json(['available' => $suggested !== null, 'items' => $items]);
    }
}
