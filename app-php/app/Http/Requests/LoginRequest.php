<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'regex:/\A.{1,72}\z/s'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Nhập email.',
            'email.email' => 'Nhập email hợp lệ.',
            'email.max' => 'Email quá dài.',
            'password.required' => 'Nhập mật khẩu.',
            'password.string' => 'Nhập mật khẩu hợp lệ.',
            'password.regex' => 'Mật khẩu vượt quá giới hạn 72 byte.',
        ];
    }
}
