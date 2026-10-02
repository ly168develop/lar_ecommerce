<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds the browser-side protections that do not depend on application logic:
 * clickjacking, MIME sniffing, referrer leakage, powerful browser features, HTTPS pinning and a CSP.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Must be set before the view renders so @vite and Vite::cspNonce() use the same nonce.
        if (config('security.csp.enabled')) {
            Vite::useCspNonce();
        }

        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

        if (config('security.hsts.enabled') && $request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age='.(int) config('security.hsts.max_age').'; includeSubDomains');
        }

        if (config('security.csp.enabled')) {
            $name = config('security.csp.report_only') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
            $headers->set($name, $this->policy());
        }

        return $response;
    }

    private function policy(): string
    {
        $nonce = Vite::cspNonce();
        // While `npm run dev` runs, Vite serves assets and HMR from its own origin. Vite usually listens on `[::1]`,
        // and a CSP source list cannot express an IPv6 literal (browsers drop it as invalid), so in that situation only
        // (never in production) the whole http:/ws: scheme is allowed for the dev-served resource types.
        $dev = $this->viteDevOrigin() ? 'http:' : null;
        $devWs = $dev ? 'ws:' : null;

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => array_filter(["'self'", "'nonce-{$nonce}'", $dev]),
            'style-src' => array_filter(["'self'", "'unsafe-inline'", $dev]),
            'img-src' => array_filter(["'self'", 'data:', 'blob:', 'https:', $this->appOrigin(), ...config('security.csp.img_sources', [])]),
            'font-src' => array_filter(["'self'", 'data:', $dev]),
            'connect-src' => array_filter(["'self'", $dev, $devWs]),
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'frame-ancestors' => ["'none'"],
            // No form-action: checkout posts to us and is then redirected to the payment gateway,
            // which Chromium would block if form-action did not list every gateway host.
        ];

        return collect($directives)->map(fn (array $sources, string $name) => $name.' '.implode(' ', $sources))->implode('; ');
    }

    /** Uploaded images are served with absolute URLs built from APP_URL, which may differ from the host in the address bar. */
    private function appOrigin(): ?string
    {
        $parts = parse_url((string) config('app.url'));

        return isset($parts['scheme'], $parts['host']) ? $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '') : null;
    }

    /** While `npm run dev` is running, Vite serves assets (and HMR websockets) from its own origin. */
    private function viteDevOrigin(): ?string
    {
        $hot = public_path('hot');

        if (app()->isProduction() || ! is_file($hot)) {
            return null;
        }

        $origin = trim((string) file_get_contents($hot));

        return preg_match('#^https?://[\w.\[\]:-]+$#', $origin) ? $origin : null;
    }
}
