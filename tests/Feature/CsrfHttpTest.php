<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CsrfHttpTest extends TestCase
{
    #[Test]
    public function live_web_post_without_csrf_token_returns_419(): void
    {
        $baseUrl = getenv('CSRF_HTTP_BASE_URL');
        if (! $baseUrl) {
            $this->markTestSkipped('Set CSRF_HTTP_BASE_URL to a running non-testing Laravel server.');
        }

        $response = Http::asForm()
            ->withOptions(['allow_redirects' => false, 'connect_timeout' => 3, 'timeout' => 10])
            ->post(rtrim($baseUrl, '/').'/ingresar', [
                'email' => 'csrf-probe@example.test',
                'password' => 'synthetic-no-token',
            ]);

        $this->assertSame(419, $response->status(), 'The live web middleware must reject a POST without a CSRF token.');
    }
}
