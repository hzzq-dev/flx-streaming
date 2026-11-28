<?php

namespace App\Providers;

use App\Models\ActivityLog;
use Filament\Forms\Components\FileUpload;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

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
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('site_settings')) {
                \App\Models\SiteSetting::current()->applyMailConfig();
            }
        } catch (\Throwable) {
            // Fallback silencioso para o .env
        }

        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Redefinição de senha — Fluxo')
                ->greeting('Olá!')
                ->line('Você está recebendo este e-mail porque solicitou a redefinição de senha da sua conta.')
                ->action('Redefinir senha', $url)
                ->line('Este link de redefinição expira em 60 minutos.')
                ->line('Se você não solicitou a redefinição de senha, nenhuma ação é necessária.')
                ->salutation("Atenciosamente,\nFluxo");
        });

        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            return (new MailMessage)
                ->subject('Confirme seu e-mail — Fluxo')
                ->greeting('Olá!')
                ->line('Clique no botão abaixo para confirmar o seu endereço de e-mail na plataforma Fluxo.')
                ->action('Confirmar e-mail', $url)
                ->line('Se você não criou uma conta, nenhuma ação é necessária.')
                ->salutation("Atenciosamente,\nFluxo");
        });
        if (request()->isSecure() || request()->header('x-forwarded-proto') === 'https') {
            URL::forceScheme('https');
        }

        FileUpload::configureUsing(function (FileUpload $component): void {
            $component
                ->disk('public')
                ->visibility('public');
        });
        
        Event::listen(Login::class, function (Login $event) {
    ActivityLog::record('login', 'Entrou no sistema', $event->user, [], $event->user->id);
});

Event::listen(Logout::class, function (Logout $event) {
    if ($event->user) {
        ActivityLog::record('logout', 'Saiu do sistema', $event->user, [], $event->user->id);
    }
});
    }
}