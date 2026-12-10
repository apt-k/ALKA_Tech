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

    $middleware->redirectGuestsTo(function ($request) {
        return $request->is('admin', 'admin/*')
            ? route('admin.login')
            : route('login');
    });

    // Pengecualian CSRF khusus notifikasi Midtrans
    $middleware->validateCsrfTokens(
        except: ['midtrans/notification']
    );

})
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
