<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_security_headers_are_sent_on_every_web_response(): void
    {
        $response = $this->get('/login')->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertMatchesRegularExpression(
            "/script-src 'self' 'nonce-[A-Za-z0-9+\/=]+' 'unsafe-eval'/",
            $csp,
        );
        $this->assertMatchesRegularExpression(
            "/style-src 'self' 'nonce-[A-Za-z0-9+\/=]+'/",
            $csp,
        );
    }

    public function test_the_csp_nonce_changes_between_requests(): void
    {
        $first = $this->nonceFrom($this->get('/login'));
        $second = $this->nonceFrom($this->get('/login'));

        $this->assertNotSame('', $first);
        $this->assertNotSame($first, $second);
    }

    public function test_pages_do_not_reference_external_cdns(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringNotContainsString('cdn.tailwindcss.com', $html);
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringNotContainsString('fonts.gstatic.com', $html);
    }

    private function nonceFrom(TestResponse $response): string
    {
        $csp = (string) $response->headers->get('Content-Security-Policy');

        preg_match("/'nonce-([^']+)'/", $csp, $matches);

        return $matches[1] ?? '';
    }
}
