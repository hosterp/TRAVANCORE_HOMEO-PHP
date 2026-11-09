<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Tests\TestCase;

class CsrfExpiredRedirectTest extends TestCase
{
    public function test_token_mismatch_redirects_to_login_with_message(): void
    {
        $request = Request::create('/login', 'POST', [
            'email' => 'admin@homeo.local',
            'password' => 'secret',
        ]);
        $request->headers->set('Accept', 'text/html');

        $response = app(ExceptionHandler::class)->render(
            $request,
            new TokenMismatchException('CSRF token mismatch.')
        );

        $this->assertTrue($response->isRedirect(route('login')));
        $this->assertTrue(session()->has('errors'));
        $this->assertTrue(session('errors')->has('email'));
    }

    public function test_login_form_posts_to_relative_path(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('action="/login"', false);
    }
}
