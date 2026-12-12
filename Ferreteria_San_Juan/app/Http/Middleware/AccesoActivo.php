<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Corta el acceso de una cuenta cuyo empleado está en la papelera, aunque
 * ya tuviera una sesión abierta o un token vigente. Va después de auth.
 */
class AccesoActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && ! $usuario->tieneAcceso()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                $usuario->currentAccessToken()?->delete();

                return response()->json(['message' => 'La cuenta no tiene acceso: su empleado está dado de baja.'], 401);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'La cuenta no tiene acceso: su empleado está dado de baja.']);
        }

        return $next($request);
    }
}
