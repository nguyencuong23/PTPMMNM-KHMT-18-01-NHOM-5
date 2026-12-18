<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    public function sendLink(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.*' => 'Nhập địa chỉ email hợp lệ, tối đa 255 ký tự.',
        ]);
        $transport = config('mail.mailers.'.config('mail.default').'.transport');

        if (! in_array($transport, ['smtp', 'sendmail', 'ses', 'ses-v2', 'postmark', 'resend', 'mailgun'], true)
            && ! ($transport === 'array' && app()->environment('testing'))) {
            return back()->withInput($credentials)
                ->withErrors(['mail' => 'Hiện chưa thể gửi email đặt lại mật khẩu. Vui lòng thử lại sau.']);
        }

        try {
            Password::sendResetLink($credentials);
        } catch (TransportExceptionInterface) {
            Log::warning('Không gửi được email đặt lại mật khẩu.');
        }

        return back()->withInput($credentials)
            ->with('status', 'Nếu email này đã đăng ký, bạn sẽ nhận được liên kết đặt lại mật khẩu. Hãy kiểm tra hộp thư đến hoặc thư rác.');
    }

    public function edit(Request $request, string $token): Response
    {
        return response()
            ->view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')])
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store');
    }

    public function update(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'token' => ['required', 'string', 'size:64'],
            'password' => ['bail', 'required', 'string', 'confirmed', 'min:8', 'regex:/\A.{1,72}\z/s'],
            'password_confirmation' => ['bail', 'required', 'string', 'same:password'],
        ], [
            'email.*' => 'Nhập địa chỉ email hợp lệ, tối đa 255 ký tự.',
            'token.*' => 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.',
            'password.required' => 'Nhập mật khẩu mới.',
            'password.string' => 'Nhập mật khẩu hợp lệ.',
            'password.min' => 'Mật khẩu cần có ít nhất 8 ký tự.',
            'password.regex' => 'Mật khẩu vượt quá giới hạn 72 byte.',
            'password.confirmed' => 'Hai lần nhập mật khẩu không khớp.',
            'password_confirmation.required' => 'Nhập lại mật khẩu.',
            'password_confirmation.string' => 'Nhập lại mật khẩu hợp lệ.',
            'password_confirmation.same' => 'Hai lần nhập mật khẩu không khớp.',
        ]);

        $status = Password::reset($credentials, function (User $user, string $password): void {
            DB::transaction(function () use ($user, $password) {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();

                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table'))
                        ->where('user_id', $user->id)->delete();
                }
            });

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['token' => 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.']);
        }

        return redirect()->route('login')->with('status', 'Bạn đã đặt lại mật khẩu thành công.');
    }
}
