<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'username' => is_string($this->input('username')) ? trim($this->input('username')) : $this->input('username'),
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    public function rules(): array
    {
        $userId = (int) $this->user()->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'bail',
                'required',
                'string',
                'alpha_dash:ascii',
                'min:3',
                'max:32',
                function (string $attribute, mixed $value, Closure $fail) use ($userId): void {
                    if (is_string($value) && User::query()->whereKeyNot($userId)->whereRaw('LOWER(username) = ?', [strtolower($value)])->exists()) {
                        $fail('Tên đăng nhập đã được sử dụng.');
                    }
                },
            ],
            'email' => [
                'bail',
                'required',
                'string',
                'email',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) use ($userId): void {
                    if (is_string($value) && User::query()->whereKeyNot($userId)->whereRaw('LOWER(email) = ?', [strtolower($value)])->exists()) {
                        $fail('Email đã được sử dụng.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.*' => 'Nhập họ và tên, tối đa 255 ký tự.',
            'username.required' => 'Tên đăng nhập cần có 3–32 ký tự, dùng chữ cái, số, dấu gạch dưới hoặc gạch ngang.',
            'username.string' => 'Tên đăng nhập cần có 3–32 ký tự, dùng chữ cái, số, dấu gạch dưới hoặc gạch ngang.',
            'username.alpha_dash' => 'Tên đăng nhập cần có 3–32 ký tự, dùng chữ cái, số, dấu gạch dưới hoặc gạch ngang.',
            'username.min' => 'Tên đăng nhập cần có 3–32 ký tự, dùng chữ cái, số, dấu gạch dưới hoặc gạch ngang.',
            'username.max' => 'Tên đăng nhập cần có 3–32 ký tự, dùng chữ cái, số, dấu gạch dưới hoặc gạch ngang.',
            'email.required' => 'Nhập địa chỉ email hợp lệ, tối đa 255 ký tự.',
            'email.string' => 'Nhập địa chỉ email hợp lệ, tối đa 255 ký tự.',
            'email.email' => 'Nhập địa chỉ email hợp lệ, tối đa 255 ký tự.',
            'email.max' => 'Nhập địa chỉ email hợp lệ, tối đa 255 ký tự.',
        ];
    }
}
