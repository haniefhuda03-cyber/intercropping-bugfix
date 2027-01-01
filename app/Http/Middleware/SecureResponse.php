<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecureResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/*', 'relay-status')) {
            $request->headers->set('Accept', 'application/json');
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        if (! $request->is('/') || ! $response->isOk()) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
        $response->headers->set('X-Frame-Options', 'DENY');
        if (! is_file(public_path('hot')) || app()->isProduction()) {
            $response->headers->set('Content-Security-Policy',
                "default-src 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'; form-action 'self'; style-src 'self' 'unsafe-inline'");
        }

        return $response;
    }
}
