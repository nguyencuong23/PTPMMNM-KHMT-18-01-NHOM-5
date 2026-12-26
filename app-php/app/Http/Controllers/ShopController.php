<?php

namespace App\Http\Controllers;

use App\Cart;
use App\Http\Requests\CartAddItemRequest;
use App\Http\Requests\CartUpdateItemRequest;
use App\Models\InvoiceItem;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Services\RecentlyViewed;
use App\Services\Recommender;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function show(Request $request, int $id, RecentlyViewed $recentlyViewed)
    {
        $product = Product::active()->with(['skus', 'category'])->findOrFail($id);
        $recentlyViewed->record($request, $product->id);

        $soldFromInvoices = (int) InvoiceItem::where('stock_code', $product->stock_code)
            ->where('quantity', '>', 0)
            ->sum('quantity');
        $soldFromOrders = (int) OrderItem::where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('status', 'completed')->where('payment_status', 'paid'))->sum('quantity');
        $soldCount = $soldFromInvoices + $soldFromOrders;

        $categoryKeyword = match ($product->categoryKey()) {
            'personal' => 'Kem đánh răng',
            'bag' => 'Túi',
            'mug' => 'Cốc',
            'lamp' => 'Đèn',
            'box' => 'Hộp',
            'clock' => 'Đồng hồ',
            'gift' => 'Thiệp',
            default => '',
        };

        $relatedQuery = Product::active()->with(['skus', 'category'])->withCount('reviews')->withAvg('reviews', 'rating')->where('id', '!=', $product->id);
        if ($product->category_id !== null) {
            $relatedQuery->where('category_id', $product->category_id);
        } elseif ($categoryKeyword !== '') {
            $relatedQuery->whereRaw('LOWER(name) LIKE LOWER(?)', ['%'.$categoryKeyword.'%']);
        }
        $relatedProducts = $relatedQuery->orderByDesc('id')->limit(8)->get();

        if ($relatedProducts->count() < 4) {
            $excludeIds = $relatedProducts->pluck('id')->push($product->id)->all();
            $fallback = Product::active()->with(['skus', 'category'])->withCount('reviews')->withAvg('reviews', 'rating')
                ->whereNotIn('id', $excludeIds)
                ->orderByDesc('id')
                ->limit(8 - $relatedProducts->count())
                ->get();
            $relatedProducts = $relatedProducts->concat($fallback);
        }

        $rawRating = $request->query('rating');
        $parsedRating = is_scalar($rawRating) ? filter_var($rawRating, FILTER_VALIDATE_INT) : false;
        $ratingFilter = ($parsedRating !== false && $parsedRating >= 1 && $parsedRating <= 5) ? (int) $parsedRating : null;

        $reviewSummary = ProductReview::summaryForProduct($product->id);
        $reviewsQuery = ProductReview::query()
            ->with('user:id,name')
            ->where('product_id', $product->id);

        if ($ratingFilter !== null) {
            $reviewsQuery->where('rating', $ratingFilter);
        }

        $reviews = $reviewsQuery
            ->latest('id')
            ->paginate(5, ['*'], 'review_page')
            ->withQueryString()
            ->fragment('danh-gia');

        if ($reviews->currentPage() > $reviews->lastPage()) {
            $params = array_filter([
                'id' => $product->id,
                'rating' => $ratingFilter,
                'sku' => is_scalar($request->query('sku')) ? $request->query('sku') : null,
                'review_page' => $reviews->lastPage() > 1 ? $reviews->lastPage() : null,
            ], fn ($value): bool => $value !== null);

            return redirect(route('products.show', $params).'#danh-gia');
        }

        $user = $request->user();
        $myReview = $user
            ? ProductReview::query()->where('product_id', $product->id)->where('user_id', $user->id)->first()
            : null;
        $canReview = $user !== null
            && $myReview === null
            && ProductReview::userHasEligiblePurchase($user, $product);

        return view('product', [
            'product' => $product,
            'soldCount' => $soldCount,
            'relatedProducts' => $relatedProducts,
            'reviewSummary' => $reviewSummary,
            'ratingFilter' => $ratingFilter,
            'reviews' => $reviews,
            'myReview' => $myReview,
            'canReview' => $canReview,
            'recentlyViewed' => $recentlyViewed->products($request, $product->id, 4),
        ]);
    }

    public function add(CartAddItemRequest $request, int $id, Recommender $recommender)
    {
        if (! $request->expectsJson() && $request->boolean('buy_now')) {
            $product = Product::find($id);
            if (! $product) {
                return back()->with('error', 'Không tìm thấy sản phẩm.');
            }
            $skus = $product->skus()->orderBy('id')->get();
            $sku = $request->has('sku_id') ? $skus->find($request->integer('sku_id'))
                : ($skus->count() === 1 ? $skus->first() : null);
            if (! $sku) {
                return back()->with('error', 'Vui lòng chọn đúng quy cách sản phẩm.');
            }
            if (! $product->is_active || ! $sku->sellable()) {
                return back()->with('error', 'Quy cách này chưa thể mua. Vui lòng chọn lại.');
            }
            if ($request->has('quoted_price') && (float) $request->input('quoted_price') !== (float) $sku->unit_price) {
                return back()->with('error', 'Giá đã thay đổi. Vui lòng kiểm tra lại.');
            }
            $quantity = $request->integer('quantity', 1);
            if ($quantity < 1 || $quantity > min(999, $sku->stock)) {
                return back()->with('error', 'Chỉ có thể mua tối đa '.min(999, $sku->stock).' sản phẩm này.');
            }
            $request->session()->put('buy_now', [
                'product_id' => $product->id,
                'sku_id' => $sku->id,
                'quantity' => $quantity,
                'quoted_price' => $sku->unit_price,
            ]);

            return redirect()->route('checkout.create', ['mode' => 'buy_now']);
        }

        $response = $this->change($request, $id, 'add');
        if ($request->expectsJson()) {
            if (!$response->isSuccessful()) {
                return $response;
            }
            $miniCartItems = $request->user()->cartItems()->with(['product', 'sku.product'])->latest('id')->get();
            $cartCount = (int) $miniCartItems->sum('quantity');
            $miniCartTotal = (float) $miniCartItems->sum(fn ($item) => $item->lineTotal());
            return response()->json([
                'ok' => true, 'quantity' => $cartCount,
                'miniCart' => view('components.mini-cart-contents', compact('miniCartItems', 'cartCount', 'miniCartTotal'))->render(),
            ]);
        }
        if ($response->getTargetUrl() === route('products.show', $id) && $request->session()->has('status')) {
            $codes = $request->user()->cartItems()->join('products', 'products.id', '=', 'cart_items.product_id')
                ->where('products.is_active', true)->orderBy('cart_items.sku_id')
                ->pluck('products.stock_code')->unique()->values()->all();
            $recommender->prefetch($codes, true);
        }

        return $response;
    }

    public function cart(Request $request, Recommender $recommender)
    {
        $page = $request->user()->cartItems()->orderBy('sku_id')->orderBy('id')->paginate(10, ['id']);
        if ($page->currentPage() > $page->lastPage()) {
            return redirect()->route('cart', ['page' => $page->lastPage()]);
        }
        $cart = Cart::price($request->user(), lineIds: $page->pluck('id')->all());

        $raw = $recommender->suggest($cart['codes'], 11, true);
        $hasMoreSuggestions = is_array($raw) && count($raw) > 10;
        $suggestions = is_array($raw) ? array_slice($raw, 0, 10) : $raw;

        $selected = $request->session()->get('cart_selection', []);

        return view('cart', $cart + [
            'page' => $page,
            'selected' => $selected,
            'selection' => Cart::selection($cart, $selected),
            'suggestions' => $suggestions,
            'hasMoreSuggestions' => $hasMoreSuggestions,
        ]);
    }

    public function select(Request $request)
    {
        $data = $request->validate(['line' => 'required|integer', 'checked' => 'sometimes|boolean', 'page' => 'required|integer|min:1']);
        $line = (int) $data['line'];
        $selected = array_diff($request->session()->get('cart_selection', []), [$line]);
        if ($request->boolean('checked') && $request->user()->cartItems()->whereKey($line)->exists()) {
            $selected[] = $line;
        }
        $request->session()->put('cart_selection', array_values($selected));

        return redirect()->route('cart', ['page' => $data['page']]);
    }

    public function suggestions(Request $request, Recommender $recommender)
    {
        $offset = max(0, $request->integer('offset', 10));
        $remaining = 30 - $offset;
        if ($remaining <= 0) {
            return response()->json(['html' => '', 'next_offset' => null]);
        }

        $codes = $request->user()->cartItems()
            ->join('products', 'products.id', '=', 'cart_items.product_id')
            ->where('products.is_active', true)
            ->orderBy('cart_items.sku_id')
            ->pluck('products.stock_code')
            ->unique()
            ->values()
            ->all();
        if (! $codes) {
            return response()->json(['html' => '', 'next_offset' => null]);
        }

        $batch = min(10, $remaining);
        $items = $recommender->suggest($codes, $batch + 1, true, $offset);
        if ($items === null) {
            return response()->json(['error' => 'Tạm thời chưa tải thêm được gợi ý.'], 503);
        }

        $hasMore = count($items) > $batch && ($offset + $batch) < 30;
        $page = array_slice($items, 0, $batch);

        return response()->json([
            'html' => view('components.suggestion-cards', ['suggestions' => $page])->render(),
            'next_offset' => $hasMore ? $offset + count($page) : null,
        ]);
    }

    public function update(CartUpdateItemRequest $request, int $id)
    {
        return $this->change($request, $id, $request->validated('action'));
    }

    private function change(Request $request, int $id, string $action)
    {
        $user = $request->user();

        return Cart::change($user, function ($items) use ($user, $request, $id, $action) {
            $page = $request->integer('page');
            $params = $page > 1 ? ['page' => $page] : [];
            $fail = fn ($message, bool $goBack = false) => $action === 'add' && $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : ($goBack ? back() : redirect()->route('cart', $params))->with('error', $message);
            if ($request->has('version') && Cart::price($user, true)['version'] !== $request->input('version')) {
                return $fail('Giỏ hàng, giá hoặc tồn kho đã thay đổi. Vui lòng kiểm tra lại.');
            }
            $product = Product::lockForUpdate()->find($id);
            if (! $product) {
                return $fail('Không tìm thấy sản phẩm.');
            }
            $skus = $product->skus()->orderBy('id')->lockForUpdate()->get();
            $sku = $request->has('sku_id') ? $skus->find($request->integer('sku_id'))
                : ($skus->count() === 1 ? $skus->first() : null);
            if (! $sku && $action === 'remove' && $request->filled('line_id')) {
                $items->whereKey($request->integer('line_id'))->where('product_id', $id)->whereNull('sku_id')->delete();

                return redirect()->route('cart', $params);
            }
            if (! $sku) {
                return $fail('Vui lòng chọn đúng quy cách sản phẩm.', true);
            }
            $item = (clone $items)->where('sku_id', $sku->id)->lockForUpdate()->first();
            if (! $item && $action !== 'add') {
                return $fail('Sản phẩm không còn trong giỏ. Vui lòng kiểm tra lại.');
            }
            if ($action === 'remove') {
                $item->delete();
            } elseif ($action === 'minus') {
                if ($item->quantity <= 1) {
                    return $fail('Vui lòng xác nhận trước khi bỏ sản phẩm.');
                }
                $item->decrement('quantity');
            } else {
                $target = $action === 'switch' ? $skus->find($request->integer('target_sku_id')) : $sku;
                if (! $product->is_active || ! $target?->sellable()) {
                    return $fail('Quy cách này chưa thể mua. Vui lòng chọn lại.');
                }
                if ($request->has('quoted_price') && (float) $request->input('quoted_price') !== (float) $target->unit_price) {
                    return $fail('Giá đã thay đổi. Vui lòng kiểm tra lại.', true);
                }
                $dest = $target->is($sku) ? $item : (clone $items)->where('sku_id', $target->id)->lockForUpdate()->first();
                $quantity = ($dest?->quantity ?? 0) + match ($action) {
                    'switch' => $target->is($sku) ? 0 : $item->quantity,
                    'accept' => 0,
                    'add' => $request->integer('quantity', 1),
                    default => 1,
                };
                if ($quantity > min(999, $target->stock)) {
                    return $fail('Chỉ có thể mua tối đa '.min(999, $target->stock).' sản phẩm này.', true);
                }
                if ($dest && $dest->quoted_price !== null && $dest->quoted_price !== $target->unit_price && $action !== 'accept') {
                    return $fail('Vui lòng xác nhận giá mới trong giỏ hàng.');
                }
                $values = ['quantity' => $quantity, 'quoted_price' => $target->unit_price];
                if ($dest) {
                    $dest->update($values);
                } else {
                    $items->create($values + ['product_id' => $id, 'sku_id' => $target->id]);
                }
                if (! $target->is($sku)) {
                    $item->delete();
                }
            }
            if ($request->expectsJson() && in_array($action, ['plus', 'minus'], true)) {
                $cart = Cart::price($user, true);
                $selection = Cart::selection($cart, $request->session()->get('cart_selection', []));
                $line = collect($cart['items'])->firstWhere('lineId', $item->id);

                return response()->json([
                    'ok' => true, 'quantity' => $line['quantity'], 'version' => $cart['version'],
                    'subtotal_formatted' => Cart::display(Cart::decimal($line['subtotal'])),
                    'total_formatted' => Cart::display(Cart::decimal($cart['total'])),
                    'selected_qty' => $selection['quantity'],
                    'selected_total' => Cart::display(Cart::decimal($selection['total'])),
                    'selected_available' => $selection['available'],
                    'total_qty' => array_sum(array_column($cart['items'], 'quantity')),
                ]);
            }

            if ($action === 'add' && $request->expectsJson()) {
                return response()->noContent();
            }

            return $action === 'add' ? back()->with('status', 'Đã thêm sản phẩm vào giỏ.') : redirect()->route('cart', $params);
        });
    }
}
