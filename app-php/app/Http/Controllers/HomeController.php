<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {

        $search = $request->query('q');
        $search = is_string($search) ? trim($search) : '';
        $params = $search === '' ? [] : ['q' => $search];
        $rawPage = $request->query('page');
        $parsedPage = $rawPage === null
            ? 1
            : (is_scalar($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false);

        if ($rawPage !== null && ($parsedPage === false || $parsedPage < 1)) {
            return redirect()->route('home', $params);
        }

        $requestedPage = (int) $parsedPage;

        $query = Product::active();
        if ($search !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $query->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", ['%'.$escaped.'%']);
        }

        $products = $query
            ->orderByDesc('id')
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
            'search' => $search,
        ]);
    }

    public function suggest(Request $request): JsonResponse
    {
        $raw = $request->query('q');
        $term = is_string($raw) ? mb_substr(trim($raw), 0, 80) : '';

        if ($term === '') {
            return response()->json(['query' => '', 'items' => []]);
        }

        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
        $pattern = '%'.$escaped.'%';

        $products = Product::active()
            ->where(function ($builder) use ($pattern) {
                $builder
                    ->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(stock_code) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            })
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $essentialsNames = [
            'Kem đánh răng',
            'Kem đánh răng thượng hạng',
            'Bàn chải đánh răng',
            'Bàn chải',
        ];

        $items = $products->map(function (Product $product) use ($essentialsNames): array {
            $isEssentials = in_array($product->name, $essentialsNames, true);
            $tile = $product->catalogTile();
            $sheet = $tile < 16 ? 0 : ($tile < 41 ? 1 : 2);
            $size = $sheet === 0 ? 4 : 5;
            $index = $tile - [0, 16, 41][$sheet];

            return [
                'id' => $product->id,
                'name' => $product->name,
                'stock_code' => $product->stock_code,
                'price' => $product->formattedUnitPrice(),
                'url' => route('products.show', $product),
                'image' => $isEssentials ? asset('images/essentials.jpg') : asset("images/catalog-{$sheet}.webp"),
                'is_essentials' => $isEssentials,
                'size' => $size,
                'col' => $index % $size,
                'row' => intdiv($index, $size),
            ];
        })->values();

        return response()->json([
            'query' => $term,
            'items' => $items,
        ]);
    }
}
