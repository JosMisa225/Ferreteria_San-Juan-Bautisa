<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Empresa;
use App\Models\EstadoCotizacion;
use App\Models\Persona;
use App\Models\Producto;
use App\Models\User;
use App\Services\CotizacionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * 10 cotizaciones de prueba fijas, una por cada cliente de ClientesSeeder,
 * con productos de ProductosSeeder (solo entorno local).
 *
 * Se crean con CotizacionService (código, empleado, estado Pendiente y
 * auditoría del administrador) y luego se cambia el estado de algunas.
 * Cada una se reconoce por la marca "[Prueba NN]" de su observación,
 * así el seeder no las duplica si se ejecuta otra vez.
 */
class CotizacionesSeeder extends Seeder
{
    /**
     * documento del cliente (DNI o RTN), fecha, días de vigencia, estado,
     * observación y líneas [código de producto, cantidad].
     * El precio de cada línea es el precio de venta actual del producto.
     */
    private const COTIZACIONES = [
        ['0601199500101', '2026-11-03', 15, 'Vencida', 'Remodelación de baño', [['FO-0001', 6], ['FO-0002', 12], ['FO-0004', 1]]],
        ['0601198800202', '2026-11-20', 15, 'Rechazada', 'Herramienta para taller', [['HE-0001', 1], ['HE-0002', 1]]],
        ['0601199200303', '2026-12-01', 15, 'Aprobada', 'Pintura de casa', [['PI-0001', 4], ['PI-0003', 2], ['PI-0004', 1]]],
        ['0601198500404', '2026-12-02', 15, 'Pendiente', 'Instalación eléctrica de cocina', [['EL-0001', 50], ['EL-0002', 4], ['EL-0003', 3], ['EL-0004', 6]]],
        ['0601200000505', '2026-12-04', 15, 'Pendiente', 'Cambio de llaves', [['FO-0003', 2]]],
        ['0601197900606', '2026-12-05', 15, 'Aprobada', 'Muro perimetral', [['CO-0001', 20], ['CO-0004', 300], ['CO-0003', 15]]],
        ['0601199700707', '2026-12-08', 15, 'Pendiente', 'Mantenimiento de portón', [['PI-0002', 1], ['PI-0003', 1]]],
        ['06019012345601', '2026-12-09', 30, 'Pendiente', 'Proyecto residencial, primera etapa', [['CO-0001', 120], ['CO-0002', 8], ['CO-0003', 80], ['CO-0004', 1500]]],
        ['06019012345602', '2026-12-10', 30, 'Aprobada', 'Equipo para cuadrilla', [['HE-0003', 2], ['HE-0004', 1]]],
        ['06019012345603', '2026-12-11', 30, 'Pendiente', 'Obra de fontanería y electricidad', [['FO-0001', 30], ['FO-0002', 60], ['EL-0001', 200], ['EL-0002', 15]]],
    ];

    public function run(CotizacionService $servicio): void
    {
        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::COTIZACIONES as $n => [$documento, $fecha, $dias, $estado, $observacion, $lineas]) {
                $marca = sprintf('[Prueba %02d]', $n + 1);
                if (Cotizacion::withTrashed()->where('observacion', 'like', $marca.'%')->exists()) {
                    continue;
                }

                $cotizacion = $servicio->crear([
                    'cliente_id' => $this->cliente($documento)->id,
                    'fecha' => $fecha,
                    'fecha_vencimiento' => now()->parse($fecha)->addDays($dias)->toDateString(),
                    'observacion' => "{$marca} {$observacion}",
                    'detalles' => array_map(function (array $linea) {
                        $producto = Producto::where('codigo', $linea[0])->firstOrFail();

                        return ['producto_id' => $producto->id, 'cantidad' => $linea[1], 'precio_unitario' => $producto->precio_venta];
                    }, $lineas),
                ]);

                if ($estado !== Cotizacion::PENDIENTE) {
                    $cotizacion->update([
                        'estado_cotizacion_id' => EstadoCotizacion::where('nombre', $estado)->firstOrFail()->id,
                    ]);
                }
            }
        } finally {
            Auth::forgetGuards();
        }
    }

    /** Cliente por DNI (natural) o RTN de empresa (jurídico). */
    private function cliente(string $documento): Cliente
    {
        $persona = Persona::where('dni', $documento)->first();
        $consulta = $persona
            ? Cliente::where('persona_id', $persona->id)
            : Cliente::where('empresa_id', Empresa::where('rtn', $documento)->firstOrFail()->id);

        return $consulta->firstOrFail();
    }
}
