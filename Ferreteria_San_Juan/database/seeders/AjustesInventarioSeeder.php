<?php

namespace Database\Seeders;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\User;
use App\Services\AjusteInventarioService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * 6 ajustes manuales de prueba en el kardex (solo entorno local): 4
 * negativos y 2 positivos, después de las compras y ventas de prueba.
 * Usa AjusteInventarioService, así que la existencia cambia junto con su
 * movimiento y nunca queda negativa. El motivo lleva la marca [Prueba]
 * para no repetirlos si el seeder se vuelve a ejecutar.
 */
class AjustesInventarioSeeder extends Seeder
{
    public const MARCA = '[Prueba]';

    /** fecha y hora, código de producto, entrada|salida, cantidad, motivo */
    private const AJUSTES = [
        ['2026-12-11 16:30', 'CO-001', 'salida', 2, 'Dos bolsas de cemento rotas al descargar'],
        ['2026-12-11 17:10', 'EL-004', 'salida', 3, 'Bombillos LED con falla de fábrica'],
        ['2026-12-11 17:40', 'FO-002', 'entrada', 6, 'Sobrante en conteo físico de codos PVC'],
        ['2026-12-12 08:15', 'PI-003', 'salida', 4, 'Brochas dañadas por humedad en bodega'],
        ['2026-12-12 08:45', 'CO-004', 'salida', 12, 'Bloques quebrados en el patio'],
        ['2026-12-12 09:20', 'HE-002', 'entrada', 1, 'Pulidora devuelta de reparación en garantía'],
    ];

    public function run(AjusteInventarioService $servicio): void
    {
        if (MovimientoInventario::withTrashed()->where('observacion', 'like', self::MARCA.'%')->exists()) {
            $this->command?->info('Los ajustes de prueba ya existen: AjustesInventarioSeeder no agrega más.');

            return;
        }

        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::AJUSTES as [$fecha, $codigo, $sentido, $cantidad, $motivo]) {
                Carbon::setTestNow($fecha); // el movimiento y su auditoría con esa fecha

                $servicio->crear([
                    'producto_id' => Producto::where('codigo', $codigo)->firstOrFail()->id,
                    'sentido' => $sentido,
                    'cantidad' => $cantidad,
                    'observacion' => self::MARCA.' '.$motivo,
                ]);
            }
        } finally {
            Carbon::setTestNow();
            Auth::forgetGuards();
        }
    }
}
