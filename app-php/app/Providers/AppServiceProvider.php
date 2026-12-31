<?php

namespace App\Providers;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AdminCounts;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([Product::class, Invoice::class, Sku::class, Voucher::class] as $model) {
            $model::created(fn () => AdminCounts::invalidate($model));
            $model::deleted(fn () => AdminCounts::invalidate($model));
        }
        Product::updated(function (Product $product) {
            if ($product->wasChanged(['is_active', 'stock_code', 'name'])) {
                AdminCounts::invalidate(Product::class);
            }
        });
        Invoice::updated(function (Invoice $invoice) {
            if ($invoice->wasChanged('invoice_no')) {
                AdminCounts::invalidate(Invoice::class);
            }
        });

        ResetPassword::toMailUsing(function (User $user, string $token): MailMessage {
            $url = rtrim(config('app.url'), '/').route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], absolute: false);

            return (new MailMessage)
                ->subject('Đặt lại mật khẩu · Tiệm Thiết Yếu')
                ->greeting('Xin chào!')
                ->line('Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.')
                ->action('Đặt lại mật khẩu', $url)
                ->line('Bạn có thể bỏ qua email này nếu không yêu cầu đặt lại mật khẩu.');
        });
    }
}
