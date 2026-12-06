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
        'email' => trim((string) $this->ask('Email')),
        'password' => $this->secret('Mật khẩu mới', false),
    ], [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12', 'regex:/\A.{1,72}\z/s'],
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
