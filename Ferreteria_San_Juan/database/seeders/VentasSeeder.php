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
        ['2026-12-01 09:15', null, 'Efectivo', [['EL-0004', 4], ['EL-0002', 2]], false],
        ['2026-12-02 10:40', '0601199200303', 'Tarjeta', 'COT-000003', false],
        ['2026-12-03 15:05', null, 'Efectivo', [['FO-0002', 10], ['FO-0004', 1]], false],
        ['2026-12-04 11:20', '0601198800202', 'Transferencia', [['HE-0002', 1]], false],
        ['2026-12-05 16:30', null, 'Efectivo', [['PI-0003', 2], ['PI-0001', 1]], true],
        ['2026-12-06 08:50', '0601197900606', 'Transferencia', 'COT-000006', false],
        ['2026-12-08 13:10', '0601200000505', 'Tarjeta', [['FO-0003', 1], ['FO-0001', 3]], false],
        ['2026-12-09 09:45', '06019012345601', 'Transferencia', [['CO-0001', 40], ['CO-0003', 25]], false],
        ['2026-12-10 14:25', '0601199700707', 'Efectivo', [['EL-0001', 25], ['EL-0003', 2]], false],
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

            foreach (self::VENTAS as $n => [$fecha, $documento, $metodo, $lineas, $anular]) {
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

                // Cobro: en efectivo paga con billetes de 100 (redondea hacia arriba); si no, una referencia.
                $datos += $metodo === MetodoPago::EFECTIVO
                    ? ['monto_recibido' => ceil($this->total($datos) / 100) * 100]
                    : ['referencia_pago' => sprintf('PRB-%06d', 1001 + $n)];

                $venta = $servicio->crear($datos);

                if ($anular) {
                    Carbon::setTestNow(Carbon::parse($fecha)->addMinutes(20));
                    $servicio->anular($venta->id, 'El cliente se arrepintió de la compra');
                }
            }
        } finally {
            Carbon::setTestNow();
            Auth::forgetGuards();
        }
    }

    /** Total con ISV que cobrará el servicio (precio vigente o cotizado). */
    private function total(array $datos): float
    {
        $lineas = isset($datos['cotizacion_id'])
            ? Cotizacion::with('detalles')->findOrFail($datos['cotizacion_id'])->detalles->map(fn ($d) => (float) $d->subtotal())
            : collect($datos['detalles'])->map(fn ($l) => round((float) Producto::findOrFail($l['producto_id'])->precio_venta * $l['cantidad'], 2));
        $subtotal = round($lineas->sum(), 2);

        return round($subtotal + round($subtotal * (float) config('ferreteria.isv'), 2), 2);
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
