<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;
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
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $expireMinutes = (int) config(
                'auth.passwords.'.config('auth.defaults.passwords').'.expire',
                60,
            );

            return (new MailMessage)
                ->subject('Reset Password Akun — Toko Dapur Unda')
                ->greeting('Halo, '.($notifiable->name ?? 'Pelanggan Toko Dapur Unda').'!')
                ->line('Kami menerima permintaan untuk mereset password akun Toko Dapur Unda Anda.')
                ->action('Reset Password Sekarang', $url)
                ->line("Tautan reset password ini hanya berlaku selama {$expireMinutes} menit.")
                ->line('Jika Anda tidak merasa mengajukan permintaan reset password, abaikan email ini. Password akun Anda tidak akan berubah.')
                ->salutation("Salam hangat,\nToko Dapur Unda");
        });
    }
}
