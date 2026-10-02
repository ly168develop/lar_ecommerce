<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_carries_the_baseline_headers(): void
    {
        $response = $this->get('/login')->assertOk();

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));
    }

    public function test_csp_uses_a_nonce_that_matches_the_page_and_forbids_plugins_and_framing(): void
    {
        $response = $this->get('/')->assertOk();
        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertNotNull($csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);

        preg_match("/script-src [^;]*'nonce-([^']+)'/", $csp, $m);
        $this->assertNotEmpty($m[1] ?? null, 'script-src carries a nonce');
        $this->assertStringNotContainsString('script-src \'self\' \'unsafe-inline\'', $csp);
    }

    public function test_nonce_changes_on_every_request(): void
    {
        $nonce = fn () => preg_match("/'nonce-([^']+)'/", $this->get('/')->headers->get('Content-Security-Policy'), $m) ? $m[1] : null;

        $first = $nonce();
        $this->refreshApplication();

        $this->assertNotSame($first, $nonce());
    }

    public function test_csp_can_run_in_report_only_mode_or_be_switched_off(): void
    {
        config(['security.csp.report_only' => true]);
        $this->get('/')->assertHeaderMissing('Content-Security-Policy')->assertHeader('Content-Security-Policy-Report-Only');

        config(['security.csp.enabled' => false]);
        $this->get('/')->assertHeaderMissing('Content-Security-Policy')->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    public function test_hsts_is_only_sent_over_https_in_production(): void
    {
        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');

        $this->app['env'] = 'production';
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
    }

    public function test_vite_dev_server_is_allowed_without_an_ipv6_literal_and_never_in_production(): void
    {
        $hot = public_path('hot');
        $had = is_file($hot) ? file_get_contents($hot) : null;
        file_put_contents($hot, 'http://[::1]:5173');

        try {
            $csp = $this->get('/login')->headers->get('Content-Security-Policy');
            $this->assertStringNotContainsString('[::1]', $csp, 'IPv6 literals make the whole source list invalid in browsers');
            $this->assertMatchesRegularExpression("/script-src [^;]*\bhttp:/", $csp);
            $this->assertMatchesRegularExpression("/connect-src [^;]*\bws:/", $csp);

            $this->app['env'] = 'production';
            $prod = $this->get('/login')->headers->get('Content-Security-Policy');
            $this->assertDoesNotMatchRegularExpression("/script-src [^;]*\bhttp:/", $prod);
        } finally {
            $had === null ? @unlink($hot) : file_put_contents($hot, $had);
        }
    }

    public function test_no_page_template_contains_inline_event_handlers_or_unnonced_scripts(): void
    {
        $offenders = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (! str_ends_with((string) $file, '.blade.php')) {
                continue;
            }
            $src = file_get_contents((string) $file);
            // on<event>="…" attributes and <script> blocks that are neither JSON-LD data nor nonced
            if (preg_match('/\son(click|change|submit|load|error|input|focus|blur|keyup|keydown|mouse\w+)\s*=/i', $src)
                || preg_match('/<script(?![^>]*(application\/ld\+json|nonce=))[^>]*>/i', $src)) {
                $offenders[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', (string) $file);
            }
        }

        $this->assertSame([], $offenders, 'inline JavaScript would be blocked by the CSP');
    }
}
