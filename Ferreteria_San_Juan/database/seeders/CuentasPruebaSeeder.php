<?php

namespace Database\Seeders;

use App\Models\Empleado;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use App\Services\EmpleadoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Cuentas para probar los roles (solo entorno local): Óscar como Cajero,
 * Julio como Bodeguero, y Rosa (conductora) y Kevin como Repartidor (solo
 * ven las rutas en las que van). Laura es vendedora: no tiene cuenta. La contraseña sale de
 * CUENTAS_PRUEBA_PASSWORD en .env; si está vacía, no crea ninguna.
 * No toca a un empleado que ya tenga cuenta.
 */
class CuentasPruebaSeeder extends Seeder
{
    /** dni del empleado, usuario, rol */
    private const CUENTAS = [
        ['0601199400802', 'oscar', 'Cajero'],
        ['0601198700803', 'julio', 'Bodeguero'],
        ['0601199000804', 'rosa', 'Repartidor'], // cargo Conductor
        ['0601200100805', 'kevin', 'Repartidor'],
    ];

    public function run(EmpleadoService $servicio): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Este seeder es solo para el entorno local.');
        }

        $clave = config('ferreteria.cuentas_prueba_password');
        if (blank($clave)) {
            $this->command?->warn('Sin CUENTAS_PRUEBA_PASSWORD en .env: no se crearon cuentas de prueba.');

            return;
        }

        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::CUENTAS as [$dni, $usuario, $rol]) {
                $empleado = Empleado::with('persona')->doesntHave('usuario')
                    ->whereHas('persona', fn ($p) => $p->where('dni', $dni))->first();
                $correo = "$usuario@ferreteria.test";
                if (! $empleado || User::where('name', $usuario)->orWhere('email', $correo)->exists()) {
                    continue;
                }

                $servicio->actualizar($empleado->id, [
                    ...$empleado->persona->only(['dni', ...Persona::CAMPOS_NOMBRE, 'sexo', 'correo']),
                    'fecha_nacimiento' => $empleado->persona->fecha_nacimiento?->toDateString(),
                    'cargo_id' => $empleado->cargo_id,
                    'fecha_contratacion' => $empleado->fecha_contratacion,
                    'crear_cuenta' => true,
                    'usuario' => $usuario,
                    'email' => $correo,
                    'password' => $clave,
                    'rol_id' => Rol::where('nombre', $rol)->firstOrFail()->id,
                ]);
            }
        } finally {
            Auth::forgetGuards();
        }
    }
}
