<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function store(LoginRequest $request): RedirectResponse
    {
        $login = $request->validated('login');
        $field = str_contains($login, '@') ? 'email' : 'username';
        $userId = User::where($field, $login)->value('id');
        $key = $userId === null
            ? 'login:unknown:'.hash('sha256', $login)
            : 'login:user:'.$userId;

        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages([
                'login' => 'Quá nhiều lần đăng nhập. Hãy thử lại sau ít phút.',
            ]);
        }

        if (! Auth::attempt([
            $field => $login,
            'password' => $request->validated('password'),
        ], $request->boolean('remember'))) {
            RateLimiter::hit($key, 300);

            throw ValidationException::withMessages([
                'login' => 'Thông tin đăng nhập không đúng.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->flash('status', 'Bạn đã đăng nhập thành công.');

        if ($request->user()->is_owner) {
            return redirect()->intended(route('admin'));
        }

        $request->session()->forget('url.intended');

        $code = $request->validated('living');
        if (is_string($code) && preg_match('/^[A-Za-z0-9_-]{1,32}$/D', $code)) {
            return redirect()->route('explore.3d', ['sku' => $code]);
        }

        return redirect()->route('home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
