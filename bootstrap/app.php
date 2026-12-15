<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));

        // Click beacons: see RecordLinkClickController for why, and what protects it instead.
        $middleware->preventRequestForgery(except: ['links/*/click']);

        // Keep the admin area (and signing in to it) working during maintenance, so it can be brought back up.
        $middleware->preventRequestsDuringMaintenance(except: ['admin', 'admin/*', 'livewire-*', 'login', 'logout', 'auth/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
