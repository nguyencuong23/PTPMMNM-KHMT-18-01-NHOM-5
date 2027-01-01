<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use App\Services\LoyaltyService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, LoyaltyService $loyalty): View
    {
        $user = $request->user();
        $loyalty->syncCompletedOrdersForUser($user);

        $errors = $request->session()->get('errors');
        $hasPasswordErrors = $errors !== null && $errors->hasAny([
            'current_password',
            'password',
            'password_confirmation',
        ]);

        $requestedTab = $request->query('tab');
        if ($hasPasswordErrors) {
            $activeTab = 'password';
        } elseif (is_string($requestedTab) && in_array($requestedTab, ['overview', 'points', 'password'], true)) {
            $activeTab = $requestedTab;
        } elseif ($request->has('points_page')) {
            $activeTab = 'points';
        } else {
            $activeTab = 'overview';
        }

        $transactions = $user->pointTransactions()
            ->with('order:id,order_code')
            ->latest('id')
            ->paginate(8, ['*'], 'points_page')
            ->appends(['tab' => 'points']);

        return view('profile', [
            'user' => $user,
            'activeTab' => $activeTab,
            'loyalty' => $loyalty->summaryForUser($user),
            'transactions' => $transactions,
            'stats' => [
                'orders' => $user->orders()->count(),
                'unread_notifications' => $user->userNotifications()->whereNull('read_at')->count(),
                'wishlist' => $user->wishlists()->count(),
                'addresses' => $user->addresses()->count(),
            ],
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->only(['name', 'username', 'email']);

        try {
            DB::transaction(fn () => $user->forceFill($data)->save());
        } catch (UniqueConstraintViolationException $exception) {
            if (User::query()->whereKeyNot($user->id)->whereRaw('LOWER(email) = ?', [strtolower($data['email'])])->exists()) {
                throw ValidationException::withMessages(['email' => 'Email đã được sử dụng.']);
            }

            if (User::query()->whereKeyNot($user->id)->whereRaw('LOWER(username) = ?', [strtolower($data['username'])])->exists()) {
                throw ValidationException::withMessages(['username' => 'Tên đăng nhập đã được sử dụng.']);
            }

            throw $exception;
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Đã cập nhật thông tin tài khoản thành công.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $request): void {
            $user->password = $request->validated('password');
            $user->save();
        });

        $request->session()->regenerate();

        return redirect()
            ->route('profile.edit', ['tab' => 'password'])
            ->with('status', 'Đã đổi mật khẩu thành công.');
    }
}
