<?php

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
        // Pengguna yang sudah login & membuka /login atau /register dikembalikan ke halaman rolenya.
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->homeRoute()));

        // Mobile memakai token Firebase (header Authorization), bukan sesi + CSRF.
        $middleware->validateCsrfTokens(except: ['kurir/lokasi/mobile', 'pesanan/mobile', 'pesanan/mobile/*']);

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
