<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = new User($request->validated());
        $user->is_owner = false;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException $exception) {
            if (User::where('email', $user->email)->exists()) {
                throw ValidationException::withMessages(['email' => 'Email đã được sử dụng.']);
            }

            if (User::where('username', $user->username)->exists()) {
                throw ValidationException::withMessages(['username' => 'Tên đăng nhập đã được sử dụng.']);
            }

            throw $exception;
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route('home')->with('status', 'Bạn đã tạo tài khoản thành công.');
    }
}
