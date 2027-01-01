<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    protected function getRedirectUrl(): string
    {
        return route('profile.edit', ['tab' => 'password']);
    }

    public function rules(): array
    {
        return [
            'current_password' => ['bail', 'required', 'string', 'current_password'],
            'password' => ['bail', 'required', 'string', 'confirmed', 'min:8', 'regex:/\A.{1,72}\z/s', 'different:current_password'],
            'password_confirmation' => ['bail', 'required', 'string', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Nhập mật khẩu hiện tại.',
            'current_password.string' => 'Nhập mật khẩu hiện tại hợp lệ.',
            'current_password.current_password' => 'Mật khẩu hiện tại không đúng.',
            'password.required' => 'Nhập mật khẩu mới.',
            'password.string' => 'Nhập mật khẩu mới hợp lệ.',
            'password.min' => 'Mật khẩu mới cần có ít nhất 8 ký tự.',
            'password.regex' => 'Mật khẩu mới vượt quá giới hạn 72 byte.',
            'password.confirmed' => 'Hai lần nhập mật khẩu mới không khớp.',
            'password.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
            'password_confirmation.required' => 'Nhập lại mật khẩu mới.',
            'password_confirmation.string' => 'Nhập lại mật khẩu mới hợp lệ.',
            'password_confirmation.same' => 'Hai lần nhập mật khẩu mới không khớp.',
        ];
    }
}
