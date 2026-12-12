<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Comprueba que el rol del usuario pueda usar la ruta (config/permisos.php).
 * Va después de auth, en la web y en la API. Responde 403 si no puede.
 */
class PermisoPorRol
{
    public function handle(Request $request, Closure $next): Response
    {
        $ruta = Str::after((string) $request->route()?->getName(), 'api.');

        abort_unless($request->user()->puedeUsar($ruta), 403, 'Su rol no tiene permiso para esta acción.');

        return $next($request);
    }
}
