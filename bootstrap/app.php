<?php

use App\Http\Middleware\RoleGuard;
use Illuminate\Auth\Middleware\Authenticate;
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
        $middleware->alias([
            'role' => RoleGuard::class,
        ]);

        // Guests trying to open a protected page are sent to the login screen.
        $middleware->redirectGuestsTo(fn () => route('login'));

        // Users who are already signed in skip the guest-only pages.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()
            ? route($request->user()->role->homeRoute())
            : route('home'));

        // Make sure authentication is checked before role checks.
        $middleware->prependToPriorityList(
            before: Authenticate::class,
            prepend: RoleGuard::class,
        );

        // Stripe calls the webhook without a session, so it must not be
        // protected by CSRF. The payload's signature is verified instead.
        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
