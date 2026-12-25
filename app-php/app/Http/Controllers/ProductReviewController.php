<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductReviewRequest;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function store(ProductReviewRequest $request, int $id): RedirectResponse
    {
        $product = Product::active()->findOrFail($id);
        $user = $request->user();
        $targetUrl = route('products.show', $product->id).'#danh-gia';

        if (! ProductReview::userHasEligiblePurchase($user, $product)) {
            return redirect($targetUrl)
                ->with('error', 'Chỉ khách hàng đã đặt mua sản phẩm này (đơn chưa bị hủy hoặc giao thất bại) mới có thể gửi đánh giá.');
        }

        if (ProductReview::query()->where('product_id', $product->id)->where('user_id', $user->id)->exists()) {
            return redirect($targetUrl)
                ->with('error', 'Bạn đã đánh giá sản phẩm này rồi. Bạn có thể chỉnh sửa đánh giá hiện có bên dưới.');
        }

        $data = $request->safe()->only(['rating', 'comment']);

        try {
            ProductReview::create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'rating' => (int) $data['rating'],
                'comment' => $data['comment'],
            ]);
        } catch (UniqueConstraintViolationException) {
            return redirect($targetUrl)
                ->with('error', 'Bạn đã đánh giá sản phẩm này rồi. Bạn có thể chỉnh sửa đánh giá hiện có bên dưới.');
        } catch (QueryException $exception) {
            report($exception);

            return redirect($targetUrl)
                ->withInput()
                ->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect($targetUrl)
            ->with('status', 'Cảm ơn bạn đã gửi đánh giá sản phẩm.');
    }

    public function update(ProductReviewRequest $request, ProductReview $review): RedirectResponse
    {
        abort_if($review->user_id !== $request->user()->id, 403);

        $targetUrl = route('products.show', $review->product_id).'#danh-gia';
        $data = $request->safe()->only(['rating', 'comment']);

        try {
            $review->update([
                'rating' => (int) $data['rating'],
                'comment' => $data['comment'],
            ]);
        } catch (QueryException $exception) {
            report($exception);

            return redirect($targetUrl)
                ->withInput()
                ->with(ProductReviewRequest::FORM_MODE, 'edit')
                ->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect($targetUrl)
            ->with('status', 'Đã cập nhật đánh giá của bạn.');
    }

    public function destroy(Request $request, ProductReview $review): RedirectResponse
    {
        abort_if($review->user_id !== $request->user()->id, 403);

        $productId = $review->product_id;
        $targetUrl = route('products.show', $productId).'#danh-gia';

        try {
            $review->delete();
        } catch (QueryException $exception) {
            report($exception);

            return redirect($targetUrl)
                ->with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.');
        }

        return redirect($targetUrl)
            ->with('status', 'Đã xóa đánh giá của bạn.');
    }
}
