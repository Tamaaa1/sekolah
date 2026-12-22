<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request and apply strict defensive HTTP security headers.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Remove information disclosure header safely
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        // Prevent Clickjacking (disallow embedding in foreign iframes)
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Prevent MIME type sniffing attacks
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Legacy XSS filter activation
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // Protect user referrers when navigating cross-origin
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Restrict unnecessary browser features & hardware sensors
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // Content Security Policy (aligned with Inertia, Vite, Google Fonts, reCAPTCHA v3, and Google Maps embeds)
        $scriptSrc = "'self' 'unsafe-inline' https://www.google.com https://www.gstatic.com";
        $connectSrc = "'self' https://www.google.com";
        $styleSrc = "'self' 'unsafe-inline' https://fonts.googleapis.com";

        if (app()->isLocal()) {
            $scriptSrc .= ' http://localhost:5173 http://127.0.0.1:5173';
            $connectSrc .= ' http://localhost:5173 http://127.0.0.1:5173 ws://localhost:5173 ws://127.0.0.1:5173';
            $styleSrc .= ' http://localhost:5173 http://127.0.0.1:5173';
        }

        $csp = implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "script-src {$scriptSrc}",
            "style-src {$styleSrc}",
            "font-src 'self' data: https://fonts.gstatic.com",
            "img-src 'self' data: blob: https:",
            "frame-src 'self' https://www.google.com https://maps.google.com",
            "connect-src {$connectSrc}",
        ]);
        $response->headers->set('Content-Security-Policy', $csp);

        // Enforce Strict-Transport-Security (HSTS) on HTTPS connections
        if ($request->isSecure() || $request->header('X-Forwarded-Proto') === 'https') {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
