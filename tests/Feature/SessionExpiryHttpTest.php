<?php

namespace Tests\Feature;

use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SessionExpiryHttpTest extends TestCase
{
    #[Test]
    public function expired_live_session_redirects_to_login(): void
    {
        $baseUrl = getenv('SESSION_EXPIRY_HTTP_BASE_URL');
        $waitSeconds = (int) (getenv('SESSION_EXPIRY_WAIT_SECONDS') ?: 0);
        $email = getenv('SESSION_EXPIRY_EMAIL');
        $password = getenv('SESSION_EXPIRY_PASSWORD');

        if (! $baseUrl || $waitSeconds < 1 || ! $email || ! $password) {
            $this->markTestSkipped('Set the session-expiry URL, wait time, and demo credentials to run this live HTTP check.');
        }

        $cookies = new CookieJar();
        $client = fn () => Http::withOptions([
            'cookies' => $cookies,
            'allow_redirects' => false,
            'connect_timeout' => 3,
            'timeout' => 10,
        ]);

        $loginPage = $client()->get(rtrim($baseUrl, '/').'/ingresar');
        $this->assertSame(200, $loginPage->status());
        $this->assertMatchesRegularExpression('/name="_token"\s+value="([^"]+)"/', $loginPage->body());
        preg_match('/name="_token"\s+value="([^"]+)"/', $loginPage->body(), $matches);

        $login = $client()->asForm()->post(rtrim($baseUrl, '/').'/ingresar', [
            '_token' => $matches[1],
            'email' => $email,
            'password' => $password,
        ]);
        $this->assertSame(302, $login->status(), 'The demo account should establish a session before waiting for expiry.');

        sleep($waitSeconds);

        $protected = $client()->get(rtrim($baseUrl, '/').'/calificaciones');
        $this->assertSame(302, $protected->status(), 'An expired session must not retain access to protected pages.');
        $this->assertStringContainsString('/ingresar', (string) $protected->header('Location'));
    }
}
