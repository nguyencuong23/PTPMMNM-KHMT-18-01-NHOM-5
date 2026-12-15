<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CartAddItemRequest extends FormRequest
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
        return [
            'product_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function quantity(): int
    {
        return (int) $this->validated('quantity', 1);
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();
                if ($validator->errors()->isNotEmpty() || $user === null) {
                    return;
                }

                $existing = (int) $user->cartItems()
                    ->where('product_id', (int) $this->input('product_id'))
                    ->value('quantity');

                if ($existing + (int) $this->input('quantity', 1) > 999) {
                    $validator->errors()->add('quantity', 'Tổng số lượng sản phẩm này trong giỏ không được vượt quá 999.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'Vui lòng chọn sản phẩm cần thêm vào giỏ.',
            'product_id.integer' => 'Mã sản phẩm không hợp lệ.',
            'product_id.exists' => 'Sản phẩm không tồn tại hoặc đã ngừng bán.',
            'quantity.integer' => 'Số lượng phải là số nguyên.',
            'quantity.min' => 'Số lượng tối thiểu là 1.',
            'quantity.max' => 'Số lượng tối đa cho mỗi lần thêm là 999.',
        ];
    }
}
