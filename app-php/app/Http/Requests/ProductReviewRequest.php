<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ProductReviewRequest extends FormRequest
{
    public const FORM_MODE = 'review_form_mode';

    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $review = $this->route('review');
        if ($review !== null) {
            return $review->user_id === $user->id;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('comment'))) {
            $this->merge([
                'comment' => trim($this->input('comment')),
            ]);
        }
    }

    protected function failedValidation(Validator $validator): void
    {
        if (! $this->expectsJson()) {
            $this->session()->flash(self::FORM_MODE, $this->isMethod('POST') ? 'create' : 'edit');
        }

        parent::failedValidation($validator);
    }

    protected function getRedirectUrl(): string
    {
        $productId = $this->isMethod('POST')
            ? (int) $this->route('id')
            : (int) ($this->route('review')?->product_id ?? 0);

        if ($productId > 0) {
            return route('products.show', $productId).'#danh-gia';
        }

        return parent::getRedirectUrl();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rating' => ['bail', 'required', 'integer', 'between:1,5'],
            'comment' => ['bail', 'required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Vui lòng chọn số sao đánh giá từ 1 đến 5.',
            'rating.integer' => 'Số sao đánh giá phải là số nguyên từ 1 đến 5.',
            'rating.between' => 'Số sao đánh giá phải nằm trong khoảng từ 1 đến 5.',
            'comment.required' => 'Vui lòng nhập nhận xét về sản phẩm.',
            'comment.string' => 'Nhận xét không hợp lệ.',
            'comment.min' => 'Nhận xét cần tối thiểu 10 ký tự để người mua khác tham khảo.',
            'comment.max' => 'Nhận xét không được vượt quá 1.000 ký tự.',
        ];
    }
}
