<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Rol;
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
 * 11 pedidos de prueba (solo entorno local), al menos uno por estado: 9 encargos
 * por WhatsApp o llamada y 2 entregas parciales de una venta de la tienda.
 *
 * Usa PedidoService y RutaService: mueve inventario, genera la venta del pedido
 * pagado al recibir y lleva las rutas de RutasSeeder a su estado final (una
 * ruta solo sale con pedidos): dos finalizadas (una con un pedido no recibido,
 * que vuelve a salir mañana), una de regreso y una en curso para hoy. Si ya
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
        // 9. Hace tres días: salió en la ruta [Prueba 1] y se entregó. La ruta se finalizó.
        $hace3 = $this->rutaDePrueba(1);
        if ($hace3) {
            $dia = $hace3->fecha->copy();
            Carbon::setTestNow($dia->copy()->setTime(7, 0));
            $pedido = $this->porEncargo('0601198800202', 80, [['CO-0001', 4], ['FO-0002', 10]], '[Prueba 9] Dejar los sacos bajo techo');
            $this->viaje($hace3, $pedido, $dia, entregado: true, finalizar: true);
        }

        // 10. Ayer: en la ruta [Prueba 2] nadie lo recibió. Vuelve a salir mañana en [Prueba 5].
        $ayer = $this->rutaDePrueba(2);
        $noRecibido = null;
        if ($ayer) {
            $dia = $ayer->fecha->copy();
            Carbon::setTestNow($dia->copy()->setTime(7, 0));
            $noRecibido = $this->porEncargo('0601198500404', 60, [['EL-0004', 6], ['EL-0002', 2]], '[Prueba 10] Casa de dos pisos, portón negro');
            $this->viaje($ayer, $noRecibido, $dia, entregado: false, finalizar: true);
        }
        Carbon::setTestNow();

        // 1. Ayer: retirado en tienda y pagado. Entregado.
        Carbon::setTestNow(today()->subDay()->setTime(14, 0));
        $retirado = $this->porEncargo('0601199500101', null, [['HE-0001', 1], ['FO-0004', 1]], '[Prueba 1] Pasa por él en la tarde');
        Carbon::setTestNow(now()->addHours(2));
        $this->pedidos->preparar($retirado->id);
        $this->pedidos->entregar($retirado->id);
        Carbon::setTestNow();

        // 2 y 3. Salen en la ruta de hoy: uno ya se entregó y el otro va en camino.
        $obra = $this->deMostrador([['CO-0001', 20], ['CO-0003', 25]], '[Prueba 2] Primera entrega: 20 sacos y toda la varilla');
        $enCamino = $this->porEncargo('0601198800202', 60, [['PI-0001', 2], ['PI-0004', 1]], '[Prueba 3] Tocar el portón verde');
        $hoy = $this->rutaDeHoy();
        foreach ([$obra, $enCamino] as $pedido) {
            $this->pedidos->preparar($pedido->id);
            $this->pedidos->asignarRuta($pedido->id, $hoy->id);
        }
        $this->rutas->iniciar($hoy->id);
        $this->comoRepartidor($hoy, fn () => $this->pedidos->entregar($obra->id));

        // 11. Hoy, ruta [Prueba 4]: ya se entregó todo y viene de regreso (falta que bodega la finalice).
        $deRegreso = $this->rutaDePrueba(4);
        if ($deRegreso) {
            $pedido = $this->porEncargo('0601199200303', 100, [['CO-0004', 50], ['CO-0003', 5]], '[Prueba 11] Bloques para el muro del patio');
            $this->viaje($deRegreso, $pedido, null, entregado: true, finalizar: false);
        }

        // 4. Preparado para la ruta programada de mañana, junto con el pedido no recibido de ayer
        //    (los dos son de San Marcos de Colón: una ruta lleva pedidos de una sola ciudad).
        $manana = $this->porEncargo('0601198500404', 150, [['CO-0002', 2], ['CO-0001', 5]], '[Prueba 4] Descargar junto al corredor');
        $this->pedidos->preparar($manana->id);
        $programada = $this->rutaDePrueba(5);
        if ($programada) {
            $this->pedidos->asignarRuta($manana->id, $programada->id);
            if ($noRecibido) {
                $this->pedidos->asignarRuta($noRecibido->id, $programada->id);
            }
        }

        // 5. Preparado: espera a que el cliente lo retire.
        $listo = $this->porEncargo('06019012345603', null, [['EL-0001', 50], ['EL-0003', 4]], '[Prueba 5] Lo recoge el encargado de la obra');
        $this->pedidos->preparar($listo->id);

        // 6 y 7. Recibidos.
        $this->porEncargo('0601198500404', 120, [['PI-0003', 3], ['HE-0003', 1]], '[Prueba 6] Llamar antes de llegar');
        $this->deMostrador([['CO-0001', 20]], '[Prueba 7] Segunda entrega: los 20 sacos restantes');

        // 8. Cancelado después de prepararlo: los productos regresaron al inventario.
        $cancelado = $this->porEncargo('0601199500101', 50, [['FO-0003', 1]], '[Prueba 8] El cliente ya no lo necesita');
        $this->pedidos->preparar($cancelado->id);
        $this->pedidos->cancelar($cancelado->id);
    }

    /** Encargo por WhatsApp o llamada, se paga al recibir. Sin costo de envío se retira en tienda. */
    private function porEncargo(string $documento, ?int $envio, array $lineas, string $observacion): Pedido
    {
        $cliente = Cliente::whereHas('persona', fn ($p) => $p->where('dni', $documento))
            ->orWhereHas('empresa', fn ($e) => $e->where('rtn', $documento))->firstOrFail();

        return $this->pedidos->crear([
            'cliente_id' => $cliente->id,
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
            ->whereHas('detalles.producto', fn ($p) => $p->where('codigo', 'CO-0003'))
            ->orderBy('id')->firstOrFail();

        return $this->pedidos->crear([
            'venta_id' => $venta->id,
            'detalles' => $this->lineas($lineas),
            'observacion' => $observacion,
        ] + $this->entrega($venta->cliente, 200));
    }

    /** Ruta programada de RutasSeeder con la marca «[Prueba N]», o null si ya no está programada. */
    private function rutaDePrueba(int $numero): ?Ruta
    {
        return Ruta::where('observacion', 'like', "[Prueba {$numero}]%")
            ->whereHas('estado', fn ($e) => $e->where('nombre', Ruta::PROGRAMADA))->first();
    }

    /**
     * Prepara el pedido, lo asigna a la ruta, la ruta sale a las 8:00, a las
     * 10:00 se marca la entrega (entregado o no recibido) y, si se pide, la ruta
     * se finaliza a las 11:30. Con $dia null ocurre hoy, a la hora actual.
     */
    private function viaje(Ruta $ruta, Pedido $pedido, ?Carbon $dia, bool $entregado, bool $finalizar): void
    {
        $this->pedidos->preparar($pedido->id);
        $this->pedidos->asignarRuta($pedido->id, $ruta->id);
        $this->rutas->iniciar($ruta->id, $dia?->copy()->setTime(8, 0));
        if ($dia) {
            Carbon::setTestNow($dia->copy()->setTime(10, 0));
        }
        $this->comoRepartidor($ruta, fn () => $entregado
            ? $this->pedidos->entregar($pedido->id)
            : $this->pedidos->noRecibido($pedido->id, 'Nadie en casa; el vecino no quiso recibirlo.'));
        if ($finalizar) {
            $this->rutas->finalizar($ruta->id, $dia?->copy()->setTime(11, 30));
        }
    }

    /**
     * Las entregas a domicilio las marca un repartidor, no el administrador:
     * la cuenta de alguien que va en esa ruta (CuentasPruebaSeeder). Sin
     * cuentas de prueba se marca en nombre del primero que va en la ruta, y la
     * auditoría (created_by) queda a nombre del administrador que corre el seeder.
     */
    private function comoRepartidor(Ruta $ruta, \Closure $paso): void
    {
        $enRuta = $ruta->personal()->pluck('empleado_id');
        $usuario = User::whereHas('rol', fn ($r) => $r->where('nombre', Rol::REPARTIDOR))->whereIn('empleado_id', $enRuta)->first()
            ?? (new User)->forceFill([
                'id' => Auth::id(),
                'name' => 'seeder',
                'empleado_id' => $enRuta->first(),
                'rol_id' => Rol::where('nombre', Rol::REPARTIDOR)->value('id'),
            ]);

        $anterior = Auth::user();
        Auth::setUser($usuario);
        try {
            $paso();
        } finally {
            Auth::setUser($anterior);
        }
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
            'repartidores' => [$this->empleadoPorDni('0601200100805')],
        ]);
    }
}
