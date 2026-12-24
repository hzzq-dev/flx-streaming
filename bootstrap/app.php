<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustHosts(
            at: function (): array {
                $host = parse_url((string) config('app.url'), PHP_URL_HOST);
                if (! is_string($host) || $host === '') {
                    return [];
                }
                $bare = preg_replace('/^www\./i', '', $host) ?: $host;
                return ['^(www\.)?' . preg_quote($bare, '/') . '$'];
            },
            subdomains: false,
        );
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(append: [\Illuminate\Session\Middleware\AuthenticateSession::class]);
        $middleware->validateCsrfTokens(except: ['csp-report']);
        $middleware->encryptCookies(except: ['flx_consent']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
