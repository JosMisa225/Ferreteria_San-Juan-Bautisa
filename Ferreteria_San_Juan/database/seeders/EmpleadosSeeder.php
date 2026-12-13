<?php

namespace Database\Seeders;

use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\Persona;
use App\Models\User;
use App\Services\EmpleadoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * 5 empleados de prueba fijos (solo entorno local), sin cuenta de acceso:
 * las cuentas se crean desde la pantalla de Empleados para no guardar
 * contraseñas en el código. Usa EmpleadoService, con la auditoría del
 * administrador. Los DNI y correos son ficticios. No repite un empleado
 * ya registrado.
 */
class EmpleadosSeeder extends Seeder
{
    /** dni, nombre, apellido, sexo, correo, cargo, fecha de contratación */
    private const EMPLEADOS = [
        ['0601199100801', 'Laura', 'Espinal', 'F', 'laura.espinal@example.com', 'Vendedor', '2025-03-10'],
        ['0601199400802', 'Óscar', 'Midence', 'M', null, 'Cajero', '2025-06-02'],
        ['0601198700803', 'Julio', 'Banegas', 'M', 'julio.banegas@example.com', 'Bodeguero', '2024-11-18'],
        ['0601199000804', 'Rosa', 'Valladares', 'F', null, 'Conductor', '2026-02-01'],
        ['0601200100805', 'Kevin', 'Amador', 'M', null, 'Repartidor', '2026-08-15'],
        ['0601199300806', 'Marvin', 'Zelaya', 'M', null, 'Conductor', '2026-09-01'],
    ];

    public function run(EmpleadoService $servicio): void
    {
        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::EMPLEADOS as [$dni, $nombre, $apellido, $sexo, $correo, $cargo, $fecha]) {
                // Idempotente: si la persona ya es empleado (aunque esté de baja), no se repite.
                $persona = Persona::withTrashed()->where('dni', $dni)->first();
                if ($persona && Empleado::withTrashed()->where('persona_id', $persona->id)->exists()) {
                    continue;
                }

                $servicio->crear([
                    'dni' => $dni, 'nombre' => $nombre, 'apellido' => $apellido, 'sexo' => $sexo, 'correo' => $correo,
                    'cargo_id' => Cargo::where('nombre', $cargo)->firstOrFail()->id,
                    'fecha_contratacion' => $fecha,
                    'crear_cuenta' => false,
                ]);
            }
        } finally {
            Auth::forgetGuards();
        }
    }
}
