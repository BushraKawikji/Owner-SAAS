<?php

use App\Http\Middleware\CompressResponse;
use App\Http\Middleware\EnsureOnboardingCompleted;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ShareBrandColors;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(CompressResponse::class);

        $middleware->alias([
            'set-locale' => SetLocale::class,
            'onboarding' => EnsureOnboardingCompleted::class,
            'brand-colors' => ShareBrandColors::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login', ['locale' => app()->getLocale()]));
        $middleware->redirectUsersTo(fn () => route('home', ['locale' => app()->getLocale()]));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
