<?php

namespace Database\Seeders;

use App\Models\CanalPedido;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Ruta;
use App\Models\TipoEntrega;
use App\Models\User;
use App\Models\Vehiculo;
use App\Models\Venta;
use App\Services\PedidoService;
use App\Services\RutaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * 8 pedidos de prueba (solo entorno local), al menos uno por estado: 6 por
 * WhatsApp o llamada y 2 entregas parciales de una venta de mostrador.
 *
 * Usa PedidoService y RutaService: mueve inventario, genera la venta del pedido
 * pagado al recibir y crea una ruta en curso para el reparto de hoy. Si ya
 * existen (marca «[Prueba N]», también en la papelera) no hace nada.
 * Requiere los seeders de direcciones, ventas, compras y rutas.
 */
class PedidosSeeder extends Seeder
{
    private const RUTA_HOY = '[Pedidos de prueba] Reparto de hoy';

    private const CONSTRUCTORA = '06019012345601';

    public function __construct(private PedidoService $pedidos, private RutaService $rutas) {}

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Estos seeders son solo para el entorno local.');
        }
        if (Pedido::withTrashed()->where('observacion', 'like', '[Prueba %')->exists()) {
            $this->command?->info('Los pedidos de prueba ya existen: PedidosSeeder no agrega más.');

            return;
        }

        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);
            // Todo o nada: si algo falla no quedan pedidos a medias.
            DB::transaction(fn () => $this->crearPedidos());
        } finally {
            Carbon::setTestNow();
            Auth::forgetGuards();
        }
    }

    private function crearPedidos(): void
    {
        // 1. Ayer: retirado en tienda y pagado. Entregado.
        Carbon::setTestNow(today()->subDay()->setTime(14, 0));
        $retirado = $this->porEncargo('WhatsApp', '0601199500101', null, [['HE-001', 1], ['FO-004', 1]], '[Prueba 1] Pasa por él en la tarde');
        Carbon::setTestNow(now()->addHours(2));
        $this->pedidos->preparar($retirado->id);
        $this->pedidos->entregar($retirado->id);
        Carbon::setTestNow();

        // 2 y 3. Salen en la ruta de hoy: uno ya se entregó y el otro va en camino.
        $obra = $this->deMostrador([['CO-001', 20], ['CO-003', 25]], '[Prueba 2] Primera entrega: 20 sacos y toda la varilla');
        $enCamino = $this->porEncargo('WhatsApp', '0601198800202', 60, [['PI-001', 2], ['PI-004', 1]], '[Prueba 3] Tocar el portón verde');
        $hoy = $this->rutaDeHoy();
        foreach ([$obra, $enCamino] as $pedido) {
            $this->pedidos->preparar($pedido->id);
            $this->pedidos->asignarRuta($pedido->id, $hoy->id);
        }
        $this->rutas->iniciar($hoy->id);
        $this->pedidos->entregar($obra->id);

        // 4. Preparado para la ruta programada de RutasSeeder, si todavía no ha salido.
        $manana = $this->porEncargo('Llamada', '0601199200303', 150, [['CO-002', 2], ['CO-001', 5]], '[Prueba 4] Descargar junto al corredor');
        $this->pedidos->preparar($manana->id);
        $programada = Ruta::where('observacion', 'like', '[Prueba 5]%')
            ->whereHas('estado', fn ($e) => $e->where('nombre', Ruta::PROGRAMADA))->first();
        if ($programada) {
            $this->pedidos->asignarRuta($manana->id, $programada->id);
        }

        // 5. Preparado: espera a que el cliente lo retire.
        $listo = $this->porEncargo('Llamada', '06019012345603', null, [['EL-001', 50], ['EL-003', 4]], '[Prueba 5] Lo recoge el encargado de la obra');
        $this->pedidos->preparar($listo->id);

        // 6 y 7. Recibidos.
        $this->porEncargo('WhatsApp', '0601198500404', 120, [['PI-003', 3], ['HE-003', 1]], '[Prueba 6] Llamar antes de llegar');
        $this->deMostrador([['CO-001', 20]], '[Prueba 7] Segunda entrega: los 20 sacos restantes');

        // 8. Cancelado después de prepararlo: los productos regresaron al inventario.
        $cancelado = $this->porEncargo('WhatsApp', '0601199500101', 50, [['FO-003', 1]], '[Prueba 8] El cliente ya no lo necesita');
        $this->pedidos->preparar($cancelado->id);
        $this->pedidos->cancelar($cancelado->id);
    }

    /** Por WhatsApp o llamada, se paga al recibir. Sin costo de envío se retira en tienda. */
    private function porEncargo(string $canal, string $documento, ?int $envio, array $lineas, string $observacion): Pedido
    {
        $cliente = Cliente::whereHas('persona', fn ($p) => $p->where('dni', $documento))
            ->orWhereHas('empresa', fn ($e) => $e->where('rtn', $documento))->firstOrFail();

        return $this->pedidos->crear([
            'cliente_id' => $cliente->id,
            'canal_pedido_id' => CanalPedido::where('nombre', $canal)->firstOrFail()->id,
            'metodo_pago_id' => MetodoPago::where('nombre', 'Efectivo')->firstOrFail()->id,
            'detalles' => $this->lineas($lineas),
            'observacion' => $observacion,
        ] + $this->entrega($cliente, $envio));
    }

    /** Entrega parcial de la venta de cemento y varilla de VentasSeeder: ya está pagada. */
    private function deMostrador(array $lineas, string $observacion): Pedido
    {
        $venta = Venta::whereHas('cliente.empresa', fn ($e) => $e->where('rtn', self::CONSTRUCTORA))
            ->whereHas('estado', fn ($e) => $e->where('nombre', Venta::PAGADA))
            ->whereHas('detalles.producto', fn ($p) => $p->where('codigo', 'CO-003'))
            ->orderBy('id')->firstOrFail();

        return $this->pedidos->crear([
            'venta_id' => $venta->id,
            'detalles' => $this->lineas($lineas),
            'observacion' => $observacion,
        ] + $this->entrega($venta->cliente, 200));
    }

    /** @return array<string, mixed> */
    private function entrega(Cliente $cliente, ?int $envio): array
    {
        if ($envio === null) {
            return ['tipo_entrega_id' => TipoEntrega::where('nombre', '!=', Pedido::DOMICILIO)->firstOrFail()->id];
        }

        return [
            'tipo_entrega_id' => TipoEntrega::where('nombre', Pedido::DOMICILIO)->firstOrFail()->id,
            'direccion_cliente_id' => $cliente->direcciones()->orderBy('id')->firstOrFail()->id,
            'costo_envio' => $envio,
            'fecha_entrega_estimada' => today()->addDay()->setTime(10, 0),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function lineas(array $lineas): array
    {
        return array_map(fn ($l) => [
            'producto_id' => Producto::where('codigo', $l[0])->firstOrFail()->id,
            'cantidad' => $l[1],
        ], $lineas);
    }

    private function empleadoPorDni(string $dni): int
    {
        return Empleado::whereHas('persona', fn ($p) => $p->where('dni', $dni))->firstOrFail()->id;
    }

    /** Marvin (conductor) y Kevin en el vehículo HAA0002: ninguno va en la ruta en curso de hoy de RutasSeeder. */
    private function rutaDeHoy(): Ruta
    {
        return $this->rutas->crear([
            'vehiculo_id' => Vehiculo::where('placa', 'HAA0002')->firstOrFail()->id,
            'fecha' => today()->toDateString(),
            'observacion' => self::RUTA_HOY,
            'conductor_id' => $this->empleadoPorDni('0601199300806'),
            'ayudantes' => [$this->empleadoPorDni('0601200100805')],
        ]);
    }
}
