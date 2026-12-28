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

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()', false);

        if (! $response->headers->has('Content-Security-Policy')) {
            $isLocal = app()->isLocal();
            $viteHttp = $isLocal ? ' http://localhost:5173 http://127.0.0.1:5173' : '';
            $viteWs = $isLocal ? ' ws://localhost:5173 ws://127.0.0.1:5173' : '';

            $directives = [
                "default-src 'self'",
                "base-uri 'self'",
                "object-src 'none'",
                "frame-ancestors 'self'",
                "form-action 'self' https://accounts.google.com",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval' blob:{$viteHttp}",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com{$viteHttp}",
                "font-src 'self' data: https://fonts.gstatic.com",
                "img-src 'self' data: blob: https:",
                "media-src 'self' data: blob:",
                "connect-src 'self' data: blob:{$viteHttp}{$viteWs}",
                "worker-src 'self' blob:",
                "manifest-src 'self'",
                "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://drive.google.com https://docs.google.com https://maps.google.com https://www.google.com",
            ];

            if (app()->isProduction() && $request->isSecure()) {
                $directives[] = 'upgrade-insecure-requests';
            }

            $response->headers->set('Content-Security-Policy', implode('; ', $directives), false);
        }

        // Enable HSTS strictly in production over HTTPS to avoid locking out non-HTTPS dev/staging
        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains',
                false
            );
        }

        return $response;
    }
}
