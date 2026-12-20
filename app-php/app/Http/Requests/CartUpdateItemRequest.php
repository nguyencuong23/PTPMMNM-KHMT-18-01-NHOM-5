<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CartUpdateItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'line_id' => ['sometimes', 'integer', 'min:1'],
            'sku_id' => ['nullable', 'integer', 'min:1'],
            'action' => ['required', 'in:plus,minus,remove,switch,accept'],
            'target_sku_id' => ['required_if:action,switch', 'integer', 'min:1'],
            'version' => ['string', 'size:64', 'required_if:action,accept'],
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
