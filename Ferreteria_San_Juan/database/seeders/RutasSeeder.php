<?php

namespace Database\Seeders;

use App\Models\Empleado;
use App\Models\Ruta;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\RutaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Datos de prueba (solo entorno local): 5 rutas con los vehículos y empleados
 * de prueba. Usa RutaService, con la auditoría del administrador. La marca
 * «[Prueba N]» en la observación evita repetirlas, también si están en la papelera.
 * Requiere VehiculosSeeder y EmpleadosSeeder.
 *
 * Aquí quedan programadas (y la 3 cancelada): una ruta solo sale con pedidos,
 * así que PedidosSeeder les asigna pedidos y las lleva a su estado final
 * (1 y 2 finalizadas, 4 de regreso, 5 programada para mañana).
 */
class RutasSeeder extends Seeder
{
    private const ROSA = '0601199000804';

    private const KEVIN = '0601200100805';

    /** Conductor. */
    private const MARVIN = '0601199300806';

    /** Ayudante: va a cargar y descargar, sin cuenta en el sistema. */
    private const ELVIN = '0601199800807';

    /** [días desde hoy, ¿se cancela?, placa, DNI del conductor, DNI de repartidores y ayudantes, observación] */
    private const RUTAS = [
        [-3, false, 'HAA0001', self::ROSA, [self::KEVIN], '[Prueba 1] Entrega de cemento y arena en Choluteca centro'],
        [-1, false, 'MAA0001', self::ROSA, [self::ELVIN], '[Prueba 2] Entrega rápida de accesorios eléctricos'],
        [-1, true, 'HAA0002', self::MARVIN, [self::KEVIN], '[Prueba 3] Cancelada por lluvia'],
        [0, false, 'HAA0003', self::ROSA, [self::ELVIN], '[Prueba 4] Reparto de bloques y varillas'],
        [1, false, 'HAA0001', self::ROSA, [self::KEVIN, self::ELVIN], '[Prueba 5] Entregas programadas para mañana'],
    ];

    public function run(RutaService $servicio): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Estos seeders son solo para el entorno local.');
        }

        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::RUTAS as [$dias, $cancelar, $placa, $dniConductor, $dniRepartidores, $observacion]) {
                if (Ruta::withTrashed()->where('observacion', $observacion)->exists()) {
                    continue;
                }

                $fecha = today()->addDays($dias);
                $ruta = $servicio->crear([
                    'vehiculo_id' => Vehiculo::where('placa', $placa)->firstOrFail()->id,
                    'fecha' => $fecha->toDateString(),
                    'observacion' => $observacion,
                    'conductor_id' => $this->empleado($dniConductor),
                    'repartidores' => array_map(fn ($dni) => $this->empleado($dni), $dniRepartidores),
                ]);

                if ($cancelar) {
                    $servicio->cancelar($ruta->id);
                }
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
