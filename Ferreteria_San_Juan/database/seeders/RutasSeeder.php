<?php

namespace Database\Seeders;

use App\Models\Empleado;
use App\Models\RolRuta;
use App\Models\Ruta;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\RutaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Datos de prueba (solo entorno local): 5 rutas, al menos una por estado, con
 * los vehículos y empleados de prueba. Usa RutaService, con la auditoría del
 * administrador. La marca «[Prueba N]» en la observación evita repetirlas,
 * también si están en la papelera. Requiere VehiculosSeeder y EmpleadosSeeder.
 */
class RutasSeeder extends Seeder
{
    private const ROSA = '0601199000804';

    private const KEVIN = '0601200100805';

    private const JULIO = '0601198700803';

    /** [días desde hoy, estado final, placa, DNI del conductor, DNI de ayudantes, observación] */
    private const RUTAS = [
        [-3, Ruta::FINALIZADA, 'HAA0001', self::ROSA, [self::KEVIN], '[Prueba 1] Entrega de cemento y arena en Choluteca centro'],
        [-1, Ruta::FINALIZADA, 'MAA0001', self::KEVIN, [], '[Prueba 2] Entrega rápida de accesorios eléctricos'],
        [-1, Ruta::CANCELADA, 'HAA0002', self::JULIO, [self::KEVIN], '[Prueba 3] Cancelada por lluvia'],
        [0, Ruta::EN_CURSO, 'HAA0003', self::ROSA, [self::JULIO], '[Prueba 4] Reparto de bloques y varillas'],
        [1, Ruta::PROGRAMADA, 'HAA0001', self::ROSA, [self::KEVIN, self::JULIO], '[Prueba 5] Entregas programadas para mañana'],
    ];

    public function run(RutaService $servicio): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Estos seeders son solo para el entorno local.');
        }

        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            $conductor = RolRuta::where('nombre', RolRuta::CONDUCTOR)->firstOrFail()->id;
            $ayudante = RolRuta::where('nombre', 'Ayudante de carga')->firstOrFail()->id;

            foreach (self::RUTAS as [$dias, $estado, $placa, $dniConductor, $dniAyudantes, $observacion]) {
                if (Ruta::withTrashed()->where('observacion', $observacion)->exists()) {
                    continue;
                }

                $fecha = today()->addDays($dias);
                $personal = [['empleado_id' => $this->empleado($dniConductor), 'rol_ruta_id' => $conductor]];
                foreach ($dniAyudantes as $dni) {
                    $personal[] = ['empleado_id' => $this->empleado($dni), 'rol_ruta_id' => $ayudante];
                }

                $ruta = $servicio->crear([
                    'vehiculo_id' => Vehiculo::where('placa', $placa)->firstOrFail()->id,
                    'fecha' => $fecha->toDateString(),
                    'observacion' => $observacion,
                    'personal' => $personal,
                ]);

                match ($estado) {
                    Ruta::FINALIZADA => [
                        $servicio->iniciar($ruta->id, $fecha->copy()->setTime(8, 0)),
                        $servicio->finalizar($ruta->id, $fecha->copy()->setTime(11, 30)),
                    ],
                    Ruta::EN_CURSO => $servicio->iniciar($ruta->id),
                    Ruta::CANCELADA => $servicio->cancelar($ruta->id),
                    default => null,
                };
            }
        } finally {
            Auth::forgetGuards();
        }
    }

    private function empleado(string $dni): int
    {
        return Empleado::whereHas('persona', fn ($p) => $p->where('dni', $dni))->firstOrFail()->id;
    }
}
