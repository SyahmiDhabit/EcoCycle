<?php

use App\Http\Middleware\EnsureBusinessIsApproved;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\DemoNotice;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request): string => route('login'));
        $middleware->web(append: [SetLocale::class, DemoNotice::class]);
        $middleware->validateCsrfTokens(except: [
            'webhooks/stripe',
        ]);
        $middleware->alias([
            'business.approved' => EnsureBusinessIsApproved::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
