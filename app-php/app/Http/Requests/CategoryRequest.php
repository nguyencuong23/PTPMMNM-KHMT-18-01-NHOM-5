<?php

namespace App\Http\Requests;

use App\Models\Category;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    public const FORM_CONTEXT = 'category_form_context';

    public function flashFormContext(): void
    {
        $this->session()->flash(self::FORM_CONTEXT, $this->route('category')?->getKey() ?? 'create');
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
        $merge = [];
        if (is_string($this->input('code'))) {
            $merge['code'] = strtoupper(trim($this->input('code')));
        }
        if (is_string($this->input('name'))) {
            $merge['name'] = trim($this->input('name'));
        }
        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $ignoreId = $this->route('category')?->getKey();

        return [
            'code' => [
                'bail',
                'required',
                'string',
                'max:32',
                'alpha_dash:ascii',
                function (string $attribute, mixed $value, Closure $fail) use ($ignoreId): void {
                    if (! is_string($value)) {
                        return;
                    }
                    $exists = Category::query()
                        ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->whereRaw('LOWER(code) = ?', [strtolower($value)])
                        ->exists();
                    if ($exists) {
                        $fail('Mã danh mục đã được sử dụng.');
                    }
                },
            ],
            'name' => [
                'bail',
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail) use ($ignoreId): void {
                    if (! is_string($value)) {
                        return;
                    }
                    $lower = mb_strtolower($value, 'UTF-8');
                    $exists = Category::query()
                        ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->pluck('name')
                        ->contains(fn (string $existing): bool => mb_strtolower($existing, 'UTF-8') === $lower);
                    if ($exists) {
                        $fail('Tên danh mục đã tồn tại.');
                    }
                },
            ],
            'image_url' => ['nullable', 'string', 'max:2048', 'regex:/\A(?:https?:\/\/\S+|(?![a-z][a-z0-9+.-]*:|\/\/)[^\s]+)\z/i'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Nhập mã danh mục.',
            'code.string' => 'Mã danh mục tối đa 32 ký tự, chỉ dùng chữ cái, chữ số, dấu gạch ngang hoặc gạch dưới.',
            'code.max' => 'Mã danh mục tối đa 32 ký tự, chỉ dùng chữ cái, chữ số, dấu gạch ngang hoặc gạch dưới.',
            'code.alpha_dash' => 'Mã danh mục tối đa 32 ký tự, chỉ dùng chữ cái, chữ số, dấu gạch ngang hoặc gạch dưới.',
            'name.required' => 'Nhập tên danh mục.',
            'name.*' => 'Tên danh mục tối đa 100 ký tự.',
            'image_url.*' => 'URL ảnh không hợp lệ (chỉ dùng http/https hoặc đường dẫn nội bộ, tối đa 2048 ký tự).',
            'image.file' => 'Tệp ảnh không hợp lệ.',
            'image.image' => 'Vui lòng chọn đúng tệp hình ảnh.',
            'image.mimes' => 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WebP.',
            'image.max' => 'Dung lượng ảnh tối đa là 5 MB.',
        ];
    }
}
