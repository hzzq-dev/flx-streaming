<?php

namespace App\Providers;

use App\Models\ActivityLog;
use Filament\Forms\Components\FileUpload;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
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