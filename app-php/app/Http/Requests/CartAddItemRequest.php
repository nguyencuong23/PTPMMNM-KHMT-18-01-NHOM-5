<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CartAddItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'sku_id' => ['sometimes', 'integer', 'min:1'],
            'quantity' => ['sometimes', 'integer', 'between:1,999'],
            'quoted_price' => ['sometimes', 'decimal:0,2', 'min:0'],
            'buy_now' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.*' => 'Vui lòng chọn số lượng từ 1 đến 999.',
            'sku_id.*' => 'Vui lòng chọn quy cách.',
            'quoted_price.*' => 'Vui lòng tải lại giá bán.',
        ];
    }
}
