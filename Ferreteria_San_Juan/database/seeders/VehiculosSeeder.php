<?php

namespace Database\Seeders;

use App\Models\TipoVehiculo;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\VehiculoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Datos de prueba (solo entorno local): 5 vehículos de reparto con placas
 * ficticias. Usa VehiculoService, que registra sus marcas y modelos, con la
 * auditoría del administrador. No repite ni modifica placas ya registradas.
 */
class VehiculosSeeder extends Seeder
{
    /** [tipo, marca, modelo, placa, año, color] */
    private const VEHICULOS = [
        ['Motocicleta', 'Honda', 'CG 125', 'MAA0001', 2021, 'Rojo'],
        ['Motocicleta', 'Yamaha', 'YBR 125', 'MAA0002', 2022, 'Negro'],
        ['Pickup', 'Toyota', 'Hilux', 'HAA0001', 2019, 'Blanco'],
        ['Pickup', 'Nissan', 'Frontier', 'HAA0002', 2017, 'Gris'],
        ['Camión', 'Isuzu', 'NPR', 'HAA0003', 2015, 'Blanco'],
    ];

    public function run(VehiculoService $servicio): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Estos seeders son solo para el entorno local.');
        }

        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::VEHICULOS as [$tipo, $marca, $modelo, $placa, $anio, $color]) {
                // También cuenta la papelera: no revive un vehículo eliminado a propósito.
                if (Vehiculo::withTrashed()->where('placa', $placa)->exists()) {
                    continue;
                }

                $servicio->crear([
                    'tipo_vehiculo_id' => TipoVehiculo::where('nombre', $tipo)->firstOrFail()->id,
                    'marca' => $marca, 'modelo' => $modelo, 'placa' => $placa, 'anio' => $anio, 'color' => $color,
                ]);
            }
        } finally {
            Auth::forgetGuards();
        }
    }
}
