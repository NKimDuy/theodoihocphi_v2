<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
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
        Paginator::useBootstrapFive();

        // Email đặt mật khẩu bằng tiếng Việt (dùng cho "Quên mật khẩu" và admin "Gửi link đặt mật khẩu").
        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('[Theo dõi học phí] Đặt mật khẩu')
            ->greeting('Chào '.$user->ho_ten.',')
            ->line('Anh/chị nhận email này vì có yêu cầu đặt mật khẩu cho tài khoản '.$user->email.'.')
            ->action('Đặt mật khẩu', route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->line('Link có hạn 60 phút. Nếu anh/chị không yêu cầu, hãy bỏ qua email này.')
            ->salutation('Trung tâm Đào tạo từ xa – Trường Đại học Mở TP.HCM'));
    }
}
