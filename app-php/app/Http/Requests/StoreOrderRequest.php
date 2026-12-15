<?php

namespace App\Http\Requests;

use App\Models\CartItem;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();
                if ($user === null) {
                    return;
                }

                $items = $user->cartItems()->with('product')->get();
                if ($items->isEmpty()) {
                    $validator->errors()->add('cart', 'Giỏ hàng đang trống.');

                    return;
                }

                foreach ($items as $item) {
                    /** @var CartItem $item */
                    $product = $item->product;
                    if ($product === null || ! $product->is_active) {
                        $name = $product?->name ?? '#'.$item->product_id;
                        $validator->errors()->add('cart', "Sản phẩm \"{$name}\" không còn bán.");

                        return;
                    }

                    if ($item->quantity < 1 || $item->quantity > 999) {
                        $validator->errors()->add('cart', "Số lượng của \"{$product->name}\" phải từ 1 đến 999.");

                        return;
                    }

                    if ((float) $product->unit_price <= 0) {
                        $validator->errors()->add('cart', "Đơn giá của \"{$product->name}\" không hợp lệ.");

                        return;
                    }
                }
            },
        ];
    }
}
