<?php

use App\Http\Middleware\BlockSearchIndexing;
use App\Http\Middleware\HandleRedirects;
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
        // Na końcu grupy web: zagląda tylko do odpowiedzi 404
        // i sprawdza, czy dla tej ścieżki jest przekierowanie.
        $middleware->appendToGroup('web', HandleRedirects::class);

        // Nagłówek X-Robots-Tag, dopóki indeksowanie jest wyłączone.
        // Na początku grupy, żeby obejmował też przekierowania z HandleRedirects.
        $middleware->prependToGroup('web', BlockSearchIndexing::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
