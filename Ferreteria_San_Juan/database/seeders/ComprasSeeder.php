<?php

namespace Database\Seeders;

use App\Models\Compra;
use App\Models\Empresa;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\CompraService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * 10 compras de prueba (solo entorno local) a los proveedores de
 * ProveedoresSeeder, en orden de fecha. Usa CompraService: cada línea suma
 * existencia con un movimiento «Entrada por compra» fechado como la compra.
 * Los números de factura son ficticios. No duplica si ya hay compras.
 */
class ComprasSeeder extends Seeder
{
    /** fecha y hora, RTN del proveedor, factura del proveedor, observación, líneas [código, cantidad, costo] */
    private const COMPRAS = [
        ['2026-12-07 08:30', '08019015000202', '001-001-01-00004512', 'Reposición de cemento y bloque',
            [['CO-0001', 100, 205.00], ['CO-0004', 500, 11.50]]],
        ['2026-12-08 10:15', '05019015000303', '002-001-01-00010877', null,
            [['EL-0001', 300, 8.75], ['EL-0002', 50, 38.00], ['EL-0003', 50, 26.50], ['EL-0004', 100, 31.00]]],
        ['2026-12-09 14:00', '08019015000404', 'PT-2026-3381', 'Pedido de temporada',
            [['PI-0001', 24, 410.00], ['PI-0002', 12, 465.00], ['PI-0003', 60, 22.00]]],
        ['2026-12-10 09:00', '06019015000101', '000-002-01-00000931', null,
            [['HE-0003', 3, 2650.00], ['HE-0004', 2, 3980.00]]],
        ['2026-12-11 11:45', '06019012345602', 'IP-00221', 'Varilla para obra',
            [['CO-0003', 150, 168.00], ['FO-0001', 40, 98.50]]],
        ['2026-12-12 08:20', '06019015000505', 'TP-0001452', 'Surtido de tornillería',
            [['TO-0001', 100, 15.50], ['TO-0003', 40, 46.00], ['TO-0004', 500, 0.80], ['HM-0001', 12, 112.00]]],
        ['2026-12-12 10:30', '06019015000606', '001-001-01-00002214', 'Temporada de siembra',
            [['JA-0001', 10, 290.00], ['JA-0003', 24, 98.00], ['JA-0004', 8, 145.00]]],
        ['2026-12-12 15:00', '05019015000707', 'SIH-7781', null,
            [['SE-0001', 36, 52.00], ['SE-0002', 24, 44.00], ['SE-0003', 12, 118.00]]],
        ['2026-12-13 09:10', '06019015000808', 'AL-2026-0098', 'Lámina para techos',
            [['CO-0008', 60, 298.00], ['CO-0007', 80, 189.00], ['TO-0006', 50, 19.50]]],
        ['2026-12-13 11:40', '06019015000101', '000-002-01-00000987', null,
            [['HM-0002', 10, 195.00], ['HM-0005', 15, 92.00], ['FO-0011', 60, 8.50]]],
    ];

    public function run(CompraService $servicio): void
    {
        if (Compra::withTrashed()->exists()) {
            $this->command?->info('Ya hay compras registradas: ComprasSeeder no agrega más.');

            return;
        }

        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::COMPRAS as [$fecha, $rtn, $factura, $observacion, $lineas]) {
                Carbon::setTestNow($fecha); // auditoría con la fecha de la compra

                $servicio->crear([
                    'proveedor_id' => Proveedor::where('empresa_id', Empresa::where('rtn', $rtn)->firstOrFail()->id)->firstOrFail()->id,
                    'numero_factura_proveedor' => $factura,
                    'fecha' => $fecha,
                    'observacion' => $observacion,
                    'detalles' => array_map(fn ($l) => [
                        'producto_id' => Producto::where('codigo', $l[0])->firstOrFail()->id,
                        'cantidad' => $l[1],
                        'costo_unitario' => $l[2],
                    ], $lineas),
                ]);
            }
        } finally {
            Carbon::setTestNow();
            Auth::forgetGuards();
        }
    }
}
