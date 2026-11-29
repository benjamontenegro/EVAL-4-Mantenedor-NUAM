<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class CsrfMiddlewareTest extends TestCase
{
    private function middleware(): VerifyCsrfToken
    {
        return new class($this->app, $this->app['encrypter']) extends VerifyCsrfToken
        {
            protected $addHttpCookie = false;

            protected function runningUnitTests()
            {
                return false;
            }
        };
    }

    private function requestWithSession(array $input): Request
    {
        $request = Request::create('/ingresar', 'POST', $input);
        $session = $this->app['session']->driver();
        $session->start();
        $request->setLaravelSession($session);

        return $request;
    }

    #[Test]
    public function a_post_without_a_csrf_token_is_rejected(): void
    {
        $request = $this->requestWithSession([]);

        $this->expectException(TokenMismatchException::class);
        $this->middleware()->handle($request, fn () => new Response('OK'));
    }

    #[Test]
    public function a_post_with_the_session_csrf_token_is_allowed(): void
    {
        $request = $this->requestWithSession([]);
        $request->merge(['_token' => $request->session()->token()]);

        $response = $this->middleware()->handle($request, fn () => new Response('OK'));

        $this->assertSame(200, $response->getStatusCode());
    }
}
