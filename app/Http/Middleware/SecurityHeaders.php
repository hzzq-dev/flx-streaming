<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Mantém /embed liberado para iframes externos; protege o restante do site
        if (! $request->is('embed/*')) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        }

        // CSP em modo Report-Only para auditar scripts/terceiros sem quebrar GAM, IMA, YouTube, OneSignal e Tailwind CDN
        $csp = implode('; ', [
            "default-src 'self' https:",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://securepubads.g.doubleclick.net https://pagead2.googlesyndication.com https://imasdk.googleapis.com https://www.googletagmanager.com https://www.google-analytics.com https://cdn.onesignal.com https://www.youtube.com https://s.ytimg.com https:",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https:",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data: https://fonts.gstatic.com https:",
            "media-src 'self' blob: https: http:",
            "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://googleads.g.doubleclick.net https://tpc.googlesyndication.com https:",
            "connect-src 'self' https: wss:",
            "object-src 'none'",
            "base-uri 'self'",
        ]);

        $response->headers->set('Content-Security-Policy-Report-Only', $csp);

        return $response;
    }
}
