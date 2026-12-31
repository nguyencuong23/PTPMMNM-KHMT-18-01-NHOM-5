<?php

namespace App\Http\Requests;

use App\Models\Voucher;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_owner;
    }

    protected function prepareForValidation(): void
    {
        $nullIfEmpty = static function (mixed $val): mixed {
            if (! is_scalar($val)) {
                return null;
            }
            $trimmed = trim((string) $val);

            return $trimmed === '' ? null : $trimmed;
        };

        $minOrder = $nullIfEmpty($this->input('min_order_amount'));

        $this->merge([
            'code' => Voucher::normalizeCode(is_scalar($this->input('code')) ? (string) $this->input('code') : null),
            'name' => is_scalar($this->input('name')) ? trim((string) $this->input('name')) : '',
            'description' => $nullIfEmpty($this->input('description')),
            'value' => $nullIfEmpty($this->input('value')),
            'max_discount' => $nullIfEmpty($this->input('max_discount')),
            'min_order_amount' => $minOrder ?? '0',
            'usage_limit' => $nullIfEmpty($this->input('usage_limit')),
            'per_user_limit' => $nullIfEmpty($this->input('per_user_limit')),
            'starts_at' => $nullIfEmpty($this->input('starts_at')),
            'expires_at' => $nullIfEmpty($this->input('expires_at')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Voucher|null $voucher */
        $voucher = $this->route('voucher');
        $ignoreId = $voucher?->getKey();
        $type = $this->input('type');

        $valueRules = match ($type) {
            Voucher::TYPE_PERCENT => ['required', 'numeric', 'gt:0', 'max:100', 'decimal:0,2'],
            Voucher::TYPE_FIXED => ['required', 'numeric', 'gt:0', 'max:999999999', 'decimal:0,2'],
            Voucher::TYPE_FREESHIP => ['nullable', 'numeric', 'min:0', 'max:999999999', 'decimal:0,2'],
            default => ['nullable', 'numeric', 'min:0'],
        };

        $maxDiscountRules = $type === Voucher::TYPE_PERCENT
            ? ['nullable', 'numeric', 'gt:0', 'max:999999999', 'decimal:0,2']
            : ['nullable'];

        $expiresRules = ['nullable', 'date'];
        if ($this->filled('starts_at')) {
            $expiresRules[] = 'after_or_equal:starts_at';
        }

        return [
            'code' => [
                'bail',
                'required',
                'string',
                'max:50',
                'alpha_dash:ascii',
                function (string $attribute, mixed $value, Closure $fail) use ($ignoreId): void {
                    if (! is_string($value)) {
                        return;
                    }
                    $exists = Voucher::query()
                        ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->whereRaw('LOWER(code) = ?', [strtolower($value)])
                        ->exists();
                    if ($exists) {
                        $fail('Mã giảm giá này đã tồn tại.');
                    }
                },
            ],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(Voucher::TYPE_LABELS))],
            'value' => $valueRules,
            'max_discount' => $maxDiscountRules,
            'min_order_amount' => ['required', 'numeric', 'min:0', 'max:999999999', 'decimal:0,2'],
            'usage_limit' => [
                'nullable',
                'integer',
                'min:1',
                'max:10000000',
                function (string $attribute, mixed $value, Closure $fail) use ($voucher): void {
                    if ($voucher !== null && $value !== null && (int) $value < $voucher->used_count) {
                        $fail("Giới hạn lượt dùng không thể nhỏ hơn số lượt đã dùng ({$voucher->used_count}).");
                    }
                },
            ],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => $expiresRules,
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.max' => 'Mã giảm giá tối đa 50 ký tự.',
            'code.alpha_dash' => 'Mã giảm giá chỉ dùng chữ cái không dấu, chữ số, dấu gạch ngang hoặc gạch dưới.',
            'name.required' => 'Vui lòng nhập tên chương trình giảm giá.',
            'name.max' => 'Tên chương trình tối đa 120 ký tự.',
            'description.max' => 'Mô tả tối đa 255 ký tự.',
            'type.required' => 'Vui lòng chọn loại giảm giá.',
            'type.in' => 'Loại giảm giá không hợp lệ.',
            'value.required' => 'Vui lòng nhập giá trị giảm.',
            'value.numeric' => 'Giá trị giảm phải là số hợp lệ.',
            'value.gt' => 'Giá trị giảm phải lớn hơn 0.',
            'value.min' => 'Giá trị giảm không được âm.',
            'value.max' => $this->input('type') === Voucher::TYPE_PERCENT
                ? 'Phần trăm giảm tối đa là 100%.'
                : 'Giá trị giảm vượt quá giới hạn cho phép.',
            'value.decimal' => 'Giá trị giảm tối đa 2 chữ số thập phân.',
            'max_discount.numeric' => 'Mức giảm tối đa phải là số hợp lệ.',
            'max_discount.gt' => 'Mức giảm tối đa phải lớn hơn 0.',
            'max_discount.decimal' => 'Mức giảm tối đa chỉ nhận tối đa 2 chữ số thập phân.',
            'min_order_amount.numeric' => 'Đơn tối thiểu phải là số hợp lệ.',
            'min_order_amount.min' => 'Đơn tối thiểu không được âm.',
            'min_order_amount.decimal' => 'Đơn tối thiểu chỉ nhận tối đa 2 chữ số thập phân.',
            'usage_limit.integer' => 'Tổng lượt dùng phải là số nguyên.',
            'usage_limit.min' => 'Tổng lượt dùng phải từ 1 trở lên.',
            'per_user_limit.integer' => 'Số lượt mỗi khách phải là số nguyên.',
            'per_user_limit.min' => 'Số lượt mỗi khách phải từ 1 trở lên.',
            'starts_at.date' => 'Thời gian bắt đầu không hợp lệ.',
            'expires_at.date' => 'Thời gian kết thúc không hợp lệ.',
            'expires_at.after_or_equal' => 'Thời gian kết thúc phải sau hoặc bằng thời gian bắt đầu.',
        ];
    }
}
