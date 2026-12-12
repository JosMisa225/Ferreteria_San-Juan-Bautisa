<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

/**
 * Autenticación de la API con tokens personales de Sanctum (Bearer).
 */
class AuthController extends Controller
{
    /** Duración del token personal, en horas. */
    private const HORAS_TOKEN = 2;

    /**
     * POST /api/login (público, limitado a 6 intentos por minuto).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $usuario = User::where('email', $datos['email'])->first();

        // Mensaje genérico: no revelar si el correo existe.
        // Mensaje genérico también si el empleado está dado de baja.
        if (! $usuario || ! Hash::check($datos['password'], $usuario->password) || ! $usuario->tieneAcceso()) {
            return response()->json(['message' => 'Credenciales inválidas.'], 401);
        }

        $expira = now()->addHours(self::HORAS_TOKEN);
        $token = $usuario->createToken('api', ['*'], $expira);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expira->toIso8601String(),
            'user' => $this->datosUsuario($usuario),
        ]);
    }

    /**
     * GET /api/me (requiere token válido).
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->datosUsuario($request->user())]);
    }

    /**
     * POST /api/logout: revoca solo el token usado en esta petición.
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /**
     * Campos públicos del usuario: nunca password ni tokens.
     *
     * @return array<string, mixed>
     */
    private function datosUsuario(User $usuario): array
    {
        return [
            'id' => $usuario->id,
            'name' => $usuario->name,
            'email' => $usuario->email,
            'rol' => $usuario->rol?->nombre,
        ];
    }
}
