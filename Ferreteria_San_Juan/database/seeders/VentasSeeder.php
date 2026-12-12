<?php

namespace Database\Seeders;

use App\Models\Cai;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Empresa;
use App\Models\MetodoPago;
use App\Models\Persona;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Services\VentaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * 10 ventas de prueba (solo entorno local), en orden de fecha:
 * 7 directas (3 a consumidor final, 1 anulada) y 3 conversiones de las
 * cotizaciones aprobadas de CotizacionesSeeder.
 *
 * Usa VentaService: descuenta inventario, calcula ISV y emite factura con
 * un CAI de PRUEBA ficticio (no es una autorización real del SAR).
 * Requiere InventarioInicialSeeder. No duplica si ya hay ventas.
 */
class VentasSeeder extends Seeder
{
    /**
     * fecha y hora, cliente (DNI/RTN o null = consumidor final), método de pago,
     * líneas [código, cantidad] o código de cotización a convertir, ¿anular?
     */
    private const VENTAS = [
        ['2026-12-01 09:15', null, 'Efectivo', [['EL-004', 4], ['EL-002', 2]], false],
        ['2026-12-02 10:40', '0601199200303', 'Tarjeta', 'COT-000003', false],
        ['2026-12-03 15:05', null, 'Efectivo', [['FO-002', 10], ['FO-004', 1]], false],
        ['2026-12-04 11:20', '0601198800202', 'Transferencia', [['HE-002', 1]], false],
        ['2026-12-05 16:30', null, 'Efectivo', [['PI-003', 2], ['PI-001', 1]], true],
        ['2026-12-06 08:50', '0601197900606', 'Transferencia', 'COT-000006', false],
        ['2026-12-08 13:10', '0601200000505', 'Tarjeta', [['FO-003', 1], ['FO-001', 3]], false],
        ['2026-12-09 09:45', '06019012345601', 'Transferencia', [['CO-001', 40], ['CO-003', 25]], false],
        ['2026-12-10 14:25', '0601199700707', 'Efectivo', [['EL-001', 25], ['EL-003', 2]], false],
        ['2026-12-11 10:00', '06019012345602', 'Transferencia', 'COT-000009', false],
    ];

    public function run(VentaService $servicio): void
    {
        if (Venta::withTrashed()->exists()) {
            $this->command?->info('Ya hay ventas registradas: VentasSeeder no agrega más.');

            return;
        }

        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);
            $this->caiDePrueba();

            foreach (self::VENTAS as [$fecha, $documento, $metodo, $lineas, $anular]) {
                Carbon::setTestNow($fecha); // la venta, su factura y su kardex con esa fecha

                $datos = ['metodo_pago_id' => MetodoPago::where('nombre', $metodo)->firstOrFail()->id];
                if (is_string($lineas)) {
                    $datos['cotizacion_id'] = Cotizacion::where('codigo', $lineas)->firstOrFail()->id;
                } else {
                    $datos['cliente_id'] = $documento ? $this->cliente($documento)->id : null;
                    $datos['detalles'] = array_map(fn ($l) => [
                        'producto_id' => Producto::where('codigo', $l[0])->firstOrFail()->id,
                        'cantidad' => $l[1],
                    ], $lineas);
                }

                $venta = $servicio->crear($datos);

                if ($anular) {
                    Carbon::setTestNow(Carbon::parse($fecha)->addMinutes(20));
                    $servicio->anular($venta->id);
                }
            }
        } finally {
            Carbon::setTestNow();
            Auth::forgetGuards();
        }
    }

    /** CAI ficticio solo para pruebas locales. */
    private function caiDePrueba(): void
    {
        Cai::withTrashed()->firstOrCreate(['codigo' => 'PRUEBA-0000-0000-0000-0000-01'], [
            'establecimiento' => '000',
            'punto_emision' => '001',
            'tipo_documento' => Cai::TIPO_FACTURA,
            'rango_inicial' => 1,
            'rango_final' => 5000,
            'fecha_limite_emision' => '2027-12-31',
            'activo' => true,
        ]);
    }

    private function cliente(string $documento): Cliente
    {
        $persona = Persona::where('dni', $documento)->first();

        return $persona
            ? Cliente::where('persona_id', $persona->id)->firstOrFail()
            : Cliente::where('empresa_id', Empresa::where('rtn', $documento)->firstOrFail()->id)->firstOrFail();
    }
}
