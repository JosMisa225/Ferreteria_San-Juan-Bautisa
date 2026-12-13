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
 * Usa AjusteInventarioService como en la pantalla: se informa cuántos hay
 * realmente (existencia ± la diferencia) y el servicio registra el ajuste.
 * El detalle lleva la marca [Prueba] para no repetirlos si el seeder se
 * vuelve a ejecutar.
 */
class AjustesInventarioSeeder extends Seeder
{
    public const MARCA = '[Prueba]';

    /** fecha y hora, código de producto, diferencia con el sistema, motivo de la lista, detalle */
    private const AJUSTES = [
        ['2026-12-11 16:30', 'CO-0001', -2, 'Producto dañado', 'Dos bolsas de cemento rotas al descargar'],
        ['2026-12-11 17:10', 'EL-0004', -3, 'Producto dañado', 'Bombillos LED con falla de fábrica'],
        ['2026-12-11 17:40', 'FO-0002', 6, 'Conteo físico', 'Sobrante de codos PVC'],
        ['2026-12-12 08:15', 'PI-0003', -4, 'Merma o desperdicio', 'Brochas dañadas por humedad en bodega'],
        ['2026-12-12 08:45', 'CO-0004', -12, 'Producto dañado', 'Bloques quebrados en el patio'],
        ['2026-12-12 09:20', 'HE-0002', 1, 'Otro', 'Pulidora devuelta de reparación en garantía'],
    ];

    public function run(AjusteInventarioService $servicio): void
    {
        if (MovimientoInventario::withTrashed()->where('observacion', 'like', '%'.self::MARCA.'%')->exists()) {
            $this->command?->info('Los ajustes de prueba ya existen: AjustesInventarioSeeder no agrega más.');

            return;
        }

        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::AJUSTES as [$fecha, $codigo, $diferencia, $motivo, $detalle]) {
                Carbon::setTestNow($fecha); // el movimiento y su auditoría con esa fecha
                $producto = Producto::where('codigo', $codigo)->firstOrFail();

                $servicio->crear([
                    'producto_id' => $producto->id,
                    'existencia_real' => (float) $producto->existencia + $diferencia,
                    'motivo' => $motivo,
                    'detalle' => self::MARCA.' '.$detalle,
                ]);
            }
        } finally {
            Carbon::setTestNow();
            Auth::forgetGuards();
        }
    }
}
