<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $rawPage = $request->query('page');
        $parsedPage = $rawPage === null
            ? 1
            : (is_scalar($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false);

        if ($rawPage !== null && ($parsedPage === false || $parsedPage < 1)) {
            $request->session()->reflash();

            return redirect()->route('wishlist.index');
        }

        $items = $request->user()
            ->wishlists()
            ->with(['product.skus', 'product.category'])
            ->latest('id')
            ->paginate(12);

        if ((int) $parsedPage > $items->lastPage()) {
            $request->session()->reflash();

            return redirect()->route('wishlist.index', $items->lastPage() > 1 ? ['page' => $items->lastPage()] : []);
        }

        return view('wishlist', [
            'items' => $items,
        ]);
    }

    public function toggle(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $existing = $user->wishlists()->where('product_id', $id)->first();

        if ($existing) {
            $existing->delete();
            $saved = false;
            $message = 'Đã bỏ sản phẩm khỏi danh sách yêu thích.';
        } else {
            $product = Product::active()->find($id);
            if (! $product) {
                $error = 'Sản phẩm không tồn tại hoặc đã ngừng bán.';

                return $request->expectsJson()
                    ? response()->json(['ok' => false, 'message' => $error], 404)
                    : back()->with('error', $error);
            }

            try {
                Wishlist::firstOrCreate([
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                ]);
            } catch (UniqueConstraintViolationException) {
                // Concurrent duplicate click already persisted the wishlist item.
            }

            $saved = true;
            $message = 'Đã lưu vào danh sách yêu thích.';
        }

        $count = $user->wishlists()->count();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'saved' => $saved,
                'count' => $count,
                'product_id' => $id,
                'message' => $message,
            ]);
        }

        return back()->with('status', $message);
    }

    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $user->wishlists()->where('product_id', $id)->delete();
        $count = $user->wishlists()->count();
        $message = 'Đã bỏ sản phẩm khỏi danh sách yêu thích.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'saved' => false,
                'count' => $count,
                'product_id' => $id,
                'message' => $message,
            ]);
        }

        $rawPage = $request->input('page');
        $parsedPage = is_scalar($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false;
        $params = ($parsedPage !== false && $parsedPage > 1) ? ['page' => (int) $parsedPage] : [];

        return redirect()->route('wishlist.index', $params)->with('status', $message);
    }
}
