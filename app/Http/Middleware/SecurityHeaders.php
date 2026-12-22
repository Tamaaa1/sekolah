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

        // Protect user referrers when navigating cross-origin
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Restrict unnecessary browser features & hardware sensors
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // Content Security Policy (aligned with Inertia, Vite, Google Fonts, reCAPTCHA v3, and Google Maps embeds)
        $scriptSrc = "'self' 'unsafe-inline' https://www.google.com https://www.gstatic.com";
        $connectSrc = "'self' https://www.google.com";
        $styleSrc = "'self' 'unsafe-inline' https://fonts.googleapis.com";
        $fontSrc = "'self' data: https://fonts.gstatic.com";
        $imgSrc = "'self' data: blob: https:";

        if (app()->isLocal()) {
            [$viteHttp, $viteWs] = $this->localViteOrigins();
            $httpList = implode(' ', $viteHttp);
            $wsList = implode(' ', $viteWs);

            $scriptSrc .= " {$httpList}";
            $connectSrc .= " {$httpList} {$wsList}";
            $styleSrc .= " {$httpList}";
            $fontSrc .= " {$httpList}";
            $imgSrc .= " {$httpList}";
        }

        $csp = implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "script-src {$scriptSrc}",
            "style-src {$styleSrc}",
            "font-src {$fontSrc}",
            "img-src {$imgSrc}",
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

    /**
     * Resolve local Vite dev server HTTP and WebSocket origins (excluding bracketed IPv6 hosts invalid in CSP3).
     *
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    private function localViteOrigins(): array
    {
        $httpOrigins = [
            'http://localhost:5173',
            'http://127.0.0.1:5173',
        ];
        $wsOrigins = [
            'ws://localhost:5173',
            'ws://127.0.0.1:5173',
        ];

        $hotFile = public_path('hot');
        if (is_file($hotFile)) {
            $hotUrl = trim((string) @file_get_contents($hotFile));
            $parsed = $hotUrl !== '' ? parse_url($hotUrl) : false;

            if (
                is_array($parsed)
                && isset($parsed['scheme'], $parsed['host'])
                && in_array($parsed['scheme'], ['http', 'https'], true)
                && ! str_contains($parsed['host'], '[')
                && ! str_contains($parsed['host'], ':')
            ) {
                $port = isset($parsed['port']) ? ":{$parsed['port']}" : '';
                $httpOrigin = "{$parsed['scheme']}://{$parsed['host']}{$port}";
                $wsScheme = $parsed['scheme'] === 'https' ? 'wss' : 'ws';
                $wsOrigin = "{$wsScheme}://{$parsed['host']}{$port}";

                $httpOrigins[] = $httpOrigin;
                $wsOrigins[] = $wsOrigin;
            }
        }

        return [array_values(array_unique($httpOrigins)), array_values(array_unique($wsOrigins))];
    }
}
