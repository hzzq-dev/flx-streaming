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
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Mantém /embed liberado para iframes externos; protege o restante do site
        if (! $request->is('embed/*')) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        }

        $frameAncestors = $request->is('embed/*') ? "frame-ancestors *" : "frame-ancestors 'self'";

        // CSP endurecido em modo Report-Only (sem curingas https: em script/style/font/frame)
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://vjs.zencdn.net https://cdn.jsdelivr.net https://imasdk.googleapis.com https://securepubads.g.doubleclick.net https://pubads.g.doubleclick.net https://*.doubleclick.net https://pagead2.googlesyndication.com https://*.googlesyndication.com https://www.googletagservices.com https://www.googletagmanager.com https://www.google-analytics.com https://cdn.onesignal.com https://*.onesignal.com https://tag.navdmp.com https://*.navdmp.com https://www.youtube.com https://s.ytimg.com",
            "style-src 'self' 'unsafe-inline' https://vjs.zencdn.net https://cdn.jsdelivr.net https://fonts.googleapis.com https://fonts.bunny.net",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data: https://fonts.gstatic.com https://fonts.bunny.net https://vjs.zencdn.net",
            "media-src 'self' blob: https: http:",
            "frame-src 'self' https://flip.osul.com.br https://www.youtube.com https://www.youtube-nocookie.com https://imasdk.googleapis.com https://*.doubleclick.net https://*.googlesyndication.com https://*.onesignal.com https://*.navdmp.com",
            "connect-src 'self' https: wss:",
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            $frameAncestors,
            "report-uri /csp-report",
        ]);

        $response->headers->set('Content-Security-Policy-Report-Only', $csp);

        return $response;
    }
}
