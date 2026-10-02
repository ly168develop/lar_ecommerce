<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content-Security-Policy
    |--------------------------------------------------------------------------
    |
    | Scripts must carry the per-request nonce (Vite adds it to its own tags; inline <script> needs
    | nonce="{{ Vite::cspNonce() }}"). Inline styles stay allowed: they are low risk next to inline scripts,
    | and Bootstrap and the admin charts set a few at runtime.
    |
    | SECURITY_CSP_REPORT_ONLY=true logs violations in the browser console without blocking anything,
    | which is the safe way to try a new page or a third-party widget.
    |
    */

    'csp' => [
        'enabled' => (bool) env('SECURITY_CSP', true),
        'report_only' => (bool) env('SECURITY_CSP_REPORT_ONLY', false),

        // Extra origins, comma separated, e.g. a CDN serving product images.
        'img_sources' => array_filter(array_map('trim', explode(',', (string) env('SECURITY_CSP_IMG_SOURCES', '')))),
    ],

    'hsts' => [
        'enabled' => (bool) env('SECURITY_HSTS', true), // only sent on HTTPS requests in production
        'max_age' => 31536000,
    ],

];
