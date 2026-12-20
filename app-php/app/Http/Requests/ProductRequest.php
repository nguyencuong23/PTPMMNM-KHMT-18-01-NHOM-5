<?php

namespace App\Http\Requests;

use App\Models\Product;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public const FORM_CONTEXT = 'product_form_context';

    public function flashFormContext(): void
    {
        $this->session()->flash(self::FORM_CONTEXT, $this->route('product')?->getKey() ?? 'create');
    }

    protected function failedValidation(Validator $validator)
    {
        if (! $this->expectsJson()) {
            $this->flashFormContext();
        }

        parent::failedValidation($validator);
    }

    protected function prepareForValidation(): void
    {
        if ($this->isMethod('POST') && is_string($this->input('stock_code'))) {
            $this->merge([
                'stock_code' => strtoupper(trim($this->input('stock_code'))),
            ]);
        }
    }

    public static function productRules(): array
    {
        return [
            'stock_quantity' => ['sometimes', 'required', 'integer', 'min:0', 'max:4294967295'],
            'name' => ['required', 'string', 'max:255'],
            'unit_price' => ['bail', 'required', 'numeric', 'regex:/\A-?\d+(?:\.\d+)?\z/', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
        ];
    }

    public function rules(): array
    {
        $rules = self::productRules();

        if ($this->isMethod('POST')) {
            $rules['stock_code'] = [
                'bail',
                'required',
                'string',
                'max:32',
                'alpha_dash:ascii',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && Product::query()->whereRaw('LOWER(stock_code) = ?', [strtolower($value)])->exists()) {
                        $fail('Mã hàng đã được sử dụng.');
                    }
                },
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'stock_code.required' => 'Nhập mã hàng.',
            'stock_code.string' => 'Mã hàng tối đa 32 ký tự, chỉ dùng chữ cái, chữ số, dấu gạch ngang hoặc gạch dưới.',
            'stock_code.max' => 'Mã hàng tối đa 32 ký tự, chỉ dùng chữ cái, chữ số, dấu gạch ngang hoặc gạch dưới.',
            'stock_code.alpha_dash' => 'Mã hàng tối đa 32 ký tự, chỉ dùng chữ cái, chữ số, dấu gạch ngang hoặc gạch dưới.',
            'name.*' => 'Nhập tên sản phẩm, tối đa 255 ký tự.',
            'stock_quantity.*' => 'Tồn kho phải là số nguyên từ 0 đến 4.294.967.295.',
            'unit_price.required' => 'Nhập đơn giá sản phẩm.',
            'unit_price.numeric' => 'Đơn giá phải là số.',
            'unit_price.regex' => 'Đơn giá phải là số.',
            'unit_price.decimal' => 'Đơn giá có tối đa 2 chữ số thập phân, dùng dấu chấm để ngăn phần thập phân.',
            'unit_price.gt' => 'Đơn giá phải lớn hơn 0.',
            'unit_price.max' => 'Đơn giá không được vượt quá 9.999.999.999,99.',
        ];
    }
}
