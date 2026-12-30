<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_response_includes_full_security_header_suite_over_https(): void
    {
        $response = $this->get('https://gscdorm.com/');

        $response->assertStatus(200);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader(
            'Strict-Transport-Security',
            'max-age=31536000; includeSubDomains; preload'
        );
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $response->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');

        $permissionsPolicy = (string) $response->headers->get('Permissions-Policy');
        $this->assertStringContainsString('camera=(self)', $permissionsPolicy);
        $this->assertStringContainsString('microphone=(self)', $permissionsPolicy);
        $this->assertStringContainsString('geolocation=(self)', $permissionsPolicy);
        $this->assertStringContainsString('payment=()', $permissionsPolicy);

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString('upgrade-insecure-requests', $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);

        // Verify the per-request CSP nonce in the header matches the inline scripts in app.blade.php
        $this->assertMatchesRegularExpression("/'nonce-([A-Za-z0-9+\/=_-]+)'/", $csp);
        preg_match("/'nonce-([A-Za-z0-9+\/=_-]+)'/", $csp, $matches);
        $nonce = $matches[1];
        $this->assertStringContainsString('nonce="'.$nonce.'"', $response->getContent());
    }

    public function test_http_request_omits_hsts_and_upgrade_insecure_requests(): void
    {
        $response = $this->get('http://localhost/');

        $response->assertStatus(200);
        $response->assertHeaderMissing('Strict-Transport-Security');
        $this->assertStringNotContainsString(
            'upgrade-insecure-requests',
            (string) $response->headers->get('Content-Security-Policy')
        );
    }

    public function test_api_response_receives_strict_api_csp_and_security_headers(): void
    {
        $response = $this->getJson('https://gscdorm.com/api/system-features/status');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader(
            'Strict-Transport-Security',
            'max-age=31536000; includeSubDomains; preload'
        );
        $response->assertHeader(
            'Content-Security-Policy',
            "default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'"
        );
    }
}
