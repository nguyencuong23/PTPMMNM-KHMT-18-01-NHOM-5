<?php

namespace App\Http\Requests;

use App\Models\CartItem;
use Illuminate\Foundation\Http\FormRequest;

class CartUpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $cartItem = $this->route('cartItem');

        return $user !== null
            && $cartItem instanceof CartItem
            && (int) $cartItem->user_id === (int) $user->id;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['bail', 'required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.required' => 'Nhập số lượng sản phẩm.',
            'quantity.integer' => 'Số lượng phải là số nguyên.',
            'quantity.min' => 'Số lượng tối thiểu là 1.',
            'quantity.max' => 'Số lượng tối đa cho mỗi mặt hàng là 999.',
        ];
    }
}
