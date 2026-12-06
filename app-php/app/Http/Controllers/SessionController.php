<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function store(LoginRequest $request): RedirectResponse
    {
        $login = $request->validated('login');
        $field = str_contains($login, '@') ? 'email' : 'username';

        if (! Auth::attempt([
            $field => $field === 'username' ? strtolower($login) : $login,
            'password' => $request->validated('password'),
        ])) {
            throw ValidationException::withMessages([
                'login' => 'Thông tin đăng nhập không đúng.',
            ]);
        }

        $request->session()->regenerate();

        if ($request->user()->is_owner) {
            return redirect()->intended(route('admin'));
        }

        $request->session()->forget('url.intended');

        return redirect('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
