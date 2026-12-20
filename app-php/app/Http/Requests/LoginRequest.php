<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'regex:/\A.{1,72}\z/s'],
            'remember' => ['sometimes', 'boolean'],
            'living' => ['nullable', 'string', 'max:32'],
        ];
    }

    public function messages(): array
    {
        return [
            'login.required' => 'Nhập email hoặc username.',
            'login.string' => 'Nhập email hoặc username hợp lệ.',
            'login.max' => 'Email hoặc username quá dài.',
            'password.required' => 'Nhập mật khẩu.',
            'password.string' => 'Nhập mật khẩu hợp lệ.',
            'password.regex' => 'Mật khẩu vượt quá giới hạn 72 byte.',
            'remember.boolean' => 'Lựa chọn ghi nhớ đăng nhập không hợp lệ.',
        ];
    }
}
