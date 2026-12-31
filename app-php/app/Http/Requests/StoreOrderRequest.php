<?php

namespace App\Http\Requests;

use App\DeliveryAreas;
use App\Models\Voucher;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('voucher_code')) {
            $normalized = Voucher::normalizeCode(is_scalar($this->input('voucher_code')) ? (string) $this->input('voucher_code') : null);
            $this->merge([
                'voucher_code' => $normalized !== '' ? $normalized : null,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9 ()-]{6,18}[0-9]$/', 'regex:/^(?:\D*\d){8,15}\D*$/'],
            ...DeliveryAreas::rules($this->province, requireWard: true),
            'address' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'shipping_method_id' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cod'],
            'checkout_key' => ['required', 'uuid'],
            'version' => ['required', 'string', 'size:64'],
            'lines' => ['sometimes', 'required', 'array', 'min:1'],
            'lines.*' => ['required', 'integer', 'min:1', 'distinct'],
            'quoted_fee' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'quoted_discount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'checkout_mode' => ['sometimes', 'in:cart,buy_now'],
            'save_address' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return DeliveryAreas::MESSAGES + [
            'required' => 'Vui lòng điền hoặc chọn thông tin này.',
            'phone.regex' => 'Vui lòng nhập số điện thoại hợp lệ (8–15 chữ số).',
            'max.string' => 'Vui lòng nhập tối đa :max ký tự.',
            'payment_method.in' => 'Vui lòng chọn thanh toán khi nhận hàng.',
        ];
    }
}
