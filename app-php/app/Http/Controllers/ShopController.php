<?php

namespace App\Http\Controllers;

use App\Cart;
use App\Models\InvoiceItem;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\Recommender;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function show(int $id)
    {
        $product = Product::active()->findOrFail($id);

        $soldFromInvoices = (int) InvoiceItem::where('stock_code', $product->stock_code)
            ->where('quantity', '>', 0)
            ->sum('quantity');
        $soldFromOrders = (int) OrderItem::where('product_id', $product->id)->sum('quantity');
        $soldCount = $soldFromInvoices + $soldFromOrders;

        $categoryKeyword = match ($product->categoryKey()) {
            'personal' => 'Kem',
            'bag' => 'BAG',
            'mug' => 'MUG',
            'lamp' => 'LIGHT',
            'box' => 'BOX',
            'clock' => 'CLOCK',
            'gift' => 'CARD',
            default => '',
        };

        $relatedQuery = Product::active()->where('id', '!=', $product->id);
        if ($categoryKeyword !== '') {
            $relatedQuery->whereRaw('LOWER(name) LIKE LOWER(?)', ['%'.$categoryKeyword.'%']);
        }
        $relatedProducts = $relatedQuery->orderByDesc('id')->limit(8)->get();

        if ($relatedProducts->count() < 4) {
            $excludeIds = $relatedProducts->pluck('id')->push($product->id)->all();
            $fallback = Product::active()
                ->whereNotIn('id', $excludeIds)
                ->orderByDesc('id')
                ->limit(8 - $relatedProducts->count())
                ->get();
            $relatedProducts = $relatedProducts->concat($fallback);
        }

        return view('product', [
            'product' => $product,
            'soldCount' => $soldCount,
            'relatedProducts' => $relatedProducts,
        ]);
    }

    public function add(Request $request, int $id, Recommender $recommender)
    {
        $request->validate(['quantity' => ['sometimes', 'required', 'integer', 'between:1,99']], [
            'quantity.*' => 'Chọn số lượng từ 1 đến 99.',
        ]);
        $response = $this->change($request, $id, 'add');
        if ($response->getTargetUrl() === route('products.show', $id) && $request->session()->has('status')) {
            $codes = $request->user()->cartItems()->join('products', 'products.id', '=', 'cart_items.product_id')
                ->where('products.is_active', true)->pluck('products.stock_code')->all();
            $recommender->prefetch($codes);
        }

        return $response;
    }

    public function cart(Request $request, Recommender $recommender)
    {
        $cart = Cart::price($request->user());
        $codes = collect($cart['items'])->pluck('product.stock_code')->filter(fn ($code) => $code !== null)->values();

        return view('cart', $cart + ['suggestions' => $recommender->suggest($codes->all())]);
    }

    public function update(Request $request, int $id)
    {
        $action = $request->validate(['action' => 'required|string|in:plus,minus,remove'])['action'];
        $response = $this->change($request, $id, $action);

        if ($request->expectsJson() && in_array($action, ['plus', 'minus'], true)) {
            $cart = Cart::price($request->user());
            $updatedItem = collect($cart['items'])->firstWhere('id', $id);
            $totalQty = array_sum(array_column($cart['items'], 'quantity'));

            return response()->json([
                'ok' => ! $request->session()->has('error'),
                'error' => $request->session()->get('error'),
                'item_id' => $id,
                'quantity' => $updatedItem['quantity'] ?? 0,
                'subtotal_formatted' => $updatedItem ? Cart::display(Cart::decimal($updatedItem['subtotal'])) : '',
                'total_formatted' => Cart::display(Cart::decimal($cart['total'])),
                'total_qty' => $totalQty,
                'version' => $cart['version'],
                'available' => $cart['available'],
            ]);
        }

        return $response;
    }

    private function change(Request $request, int $id, string $action)
    {
        $addQty = $action === 'add'
            ? $request->integer('quantity', 1)
            : 1;

        return Cart::change($request->user(), function ($items) use ($id, $action, $addQty) {
            $item = $items->where('product_id', $id)->lockForUpdate()->first();
            if (!$item && $action !== 'add') {
                return redirect()->route('cart')->with('error', 'Sản phẩm không còn trong giỏ. Vui lòng kiểm tra lại.');
            }

            if ($action === 'remove') {
                $item->delete();
            } elseif ($action === 'minus') {
                if ($item->quantity <= 1) {
                    return redirect()->route('cart')->with('error', 'Vui lòng xác nhận trước khi bỏ sản phẩm.');
                }
                $item->decrement('quantity');
            } else {
                $product = Product::active()->whereKey($id)->lockForUpdate()->first();
                if (!$product) {
                    return redirect()->route('cart')->with('error', 'Sản phẩm đã ngừng bán. Vui lòng kiểm tra lại giỏ hàng.');
                }
                if (($item?->quantity ?? 0) + $addQty > 999) {
                    return back()->with('error', 'Tối đa 999 sản phẩm mỗi loại.');
                }
                if (($item?->quantity ?? 0) + $addQty > $product->stock_quantity) {
                    return back()->with('error', "Kho chỉ còn {$product->stock_quantity} sản phẩm. Vui lòng kiểm tra giỏ hàng.");
                }
                if ($item) {
                    $item->increment('quantity', $addQty);
                } else {
                    $items->create(['product_id' => $id, 'quantity' => $addQty]);
                }
            }

            return $action === 'add'
                ? back()->with('status', 'Đã thêm sản phẩm vào giỏ.')
                : redirect()->route('cart');
        });
    }
}
