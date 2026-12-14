<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['bail', 'required', 'string', 'alpha_dash:ascii', 'min:3', 'max:32', 'unique:users,username'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['bail', 'required', 'string', 'confirmed', 'min:8', 'regex:/\A.{1,72}\z/s'],
            'password_confirmation' => ['bail', 'required', 'string', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.*' => 'Nhập họ và tên, tối đa 255 ký tự.',
            'username.unique' => 'Tên đăng nhập đã được sử dụng.',
            'username.*' => 'Tên đăng nhập cần có 3–32 ký tự, dùng chữ cái, số, dấu gạch dưới hoặc gạch ngang.',
            'email.unique' => 'Email đã được sử dụng.',
            'email.*' => 'Nhập địa chỉ email hợp lệ, tối đa 255 ký tự.',
            'password.required' => 'Nhập mật khẩu.',
            'password.string' => 'Nhập mật khẩu hợp lệ.',
            'password.min' => 'Mật khẩu cần có ít nhất 8 ký tự.',
            'password.regex' => 'Mật khẩu vượt quá giới hạn 72 byte.',
            'password.confirmed' => 'Hai lần nhập mật khẩu không khớp.',
            'password_confirmation.required' => 'Nhập lại mật khẩu.',
            'password_confirmation.string' => 'Nhập lại mật khẩu hợp lệ.',
            'password_confirmation.same' => 'Hai lần nhập mật khẩu không khớp.',
        ];
    }
}
