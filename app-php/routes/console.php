<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('owner:create', function (): int {
    $askText = function (string $question): string {
        // Read from the Windows terminal without Symfony switching PHP to the OEM code page.
        if (PHP_OS_FAMILY === 'Windows' && stream_isatty(STDIN)) {
            $this->output->write($question.': ');

            return trim((string) fgets(STDIN));
        }

        return trim((string) $this->ask($question));
    };

    $account = Validator::make([
        'name' => $askText('Tên chủ cửa hàng'),
        'username' => strtolower($askText('Username (3–32 ký tự, dùng chữ, số, _ hoặc -)')),
        'email' => $askText('Email'),
        'password' => $this->secret('Mật khẩu mới', false),
        'password_confirmation' => $this->secret('Nhập lại mật khẩu', false),
    ], [
        'name' => ['required', 'string', 'max:255'],
        'username' => ['required', 'alpha_dash:ascii', 'min:3', 'max:32', 'unique:users,username'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:8', 'regex:/\A.{1,72}\z/s', 'confirmed'],
    ], [
        'username.unique' => 'Username đã được sử dụng.',
        'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
        'password.confirmed' => 'Hai lần nhập mật khẩu không khớp.',
    ]);

    if ($account->fails()) {
        $this->error($account->errors()->first());

        return 1;
    }

    $owner = new User($account->validated());
    $owner->is_owner = true;
    $owner->save();

    $this->info('Đã tạo tài khoản chủ cửa hàng.');

    return 0;
})->purpose('Tạo tài khoản chủ cửa hàng');
