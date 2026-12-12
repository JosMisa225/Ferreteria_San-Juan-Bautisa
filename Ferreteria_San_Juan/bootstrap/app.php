<?php

use App\Http\Middleware\AccesoActivo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Bloquea cuentas cuyo empleado está en la papelera (se usa tras auth).
        $middleware->alias(['acceso' => AccesoActivo::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // La API siempre responde JSON (401, 404, 422, 429...), aunque falte Accept.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
