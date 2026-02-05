<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        // Configuración para las rutas API personalizadas
        apiPrefix: 'kontaxpro',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Para rutas API
        /*$middleware->api(prepend: [
            \App\Http\Middleware\CorsMiddleware::class,
        ]);

        // También para rutas web si es necesario
        $middleware->web(prepend: [
            // ... otros middlewares web
        ]);*/

        // O globalmente para todas las rutas
        $middleware->prepend([
            \App\Http\Middleware\CorsMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
