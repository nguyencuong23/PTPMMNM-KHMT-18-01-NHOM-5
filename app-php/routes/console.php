<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('owner:create', function (): int {
    $account = Validator::make([
        'name' => trim((string) $this->ask('Tên chủ cửa hàng')),
        'username' => strtolower(trim((string) $this->ask('Username (3–32 ký tự, dùng chữ, số, _ hoặc -)'))),
        'email' => trim((string) $this->ask('Email')),
        'password' => $this->secret('Mật khẩu mới', false),
        'password_confirmation' => $this->secret('Nhập lại mật khẩu', false),
    ], [
        'name' => ['required', 'string', 'max:255'],
        'username' => ['required', 'alpha_dash:ascii', 'min:3', 'max:32', 'unique:users,username'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12', 'regex:/\A.{1,72}\z/s', 'confirmed'],
    ], [
        'username.unique' => 'Username đã được sử dụng.',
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
