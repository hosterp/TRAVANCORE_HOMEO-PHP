<?php

use App\Http\Middleware\CaptureAuditAction;
use App\Http\Middleware\ForceUppercaseInput;
use App\Http\Middleware\LogReportAccess;
use App\Http\Middleware\TrimStrings;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->replace(Illuminate\Foundation\Http\Middleware\TrimStrings::class, TrimStrings::class);
        $middleware->web(append: [
            ForceUppercaseInput::class,
            CaptureAuditAction::class,
            LogReportAccess::class,
        ]);
        $middleware->api(append: [
            CaptureAuditAction::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // TokenMismatchException is converted to HttpException(419) before render callbacks run.
        $exceptions->render(function (HttpException $e, Request $request) {
            if (
                $e->getStatusCode() !== 419
                || ! $e->getPrevious() instanceof TokenMismatchException
                || $request->expectsJson()
            ) {
                return null;
            }

            return redirect()
                ->guest(route('login'))
                ->withInput($request->except(['_token', 'password', 'password_confirmation']))
                ->withErrors([
                    'email' => 'Your session expired. Refresh the page and try again — use the same address (for example http://127.0.0.1:8000) the whole time.',
                ]);
        });
    })->create();
