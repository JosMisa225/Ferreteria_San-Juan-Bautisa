<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\DetallePedido;
use App\Models\DireccionCliente;
use App\Models\EntregaRuta;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Ruta;
use App\Models\Venta;
use App\Queries\RutaQuery;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de pedidos (SSR y API). Cada operación es una sola transacción.
 *
 * Reglas:
 * - Solo se editan pedidos recibidos.
 * - El inventario sale al preparar y regresa si se cancela. Un pedido de
 *   mostrador no lo mueve: sus productos ya salieron con la venta.
 * - La ruta de un pedido es un viaje en entregas_ruta. «En ruta» lo pone
 *   RutaService al iniciar la ruta.
 * - El repartidor o conductor marca cada viaje: Entregado o No recibido. Basta
 *   con que lo marque uno. Cuando todos los de la ruta tienen resultado, la
 *   ruta pasa sola a «De regreso».
 * - Al entregar un pedido que se paga al recibir, se genera su venta.
 * - Quién hace cada paso lo decide Pedido::rolPuede (403 si no le toca).
 */
class PedidoService
{
    public const RELACIONES = [
        'cliente.persona', 'cliente.empresa', 'tipoEntrega', 'empleado.persona', 'estado',
        'venta.factura.cai', 'metodoPago', 'direccion', 'ruta.vehiculo', 'ruta.estado', 'entregas.ruta', 'entregas.resultado',
        'detalles.producto.unidadMedida',
    ];

    public function __construct(
        private InventarioService $inventario,
        private VentaService $ventas,
    ) {}

    /**
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function crear(array $datos): Pedido
    {
        return DB::transaction(function () use ($datos) {
            $venta = empty($datos['venta_id']) ? null : $this->bloquearVenta($datos['venta_id']);
            $lineas = $venta ? $this->lineasDeVenta($venta, $datos['detalles']) : $this->lineasConPrecio($datos['detalles']);

            $pedido = Pedido::create($this->campos($datos, $venta) + [
                'codigo' => $this->siguienteCodigo(),
                'venta_id' => $venta?->id,
                'desde_venta' => $venta !== null,
                // El empleado es quien tiene la sesión, no un dato del cliente HTTP.
                'empleado_id' => Auth::user()->empleado_id,
                'estado_pedido_id' => $this->estadoId(Pedido::RECIBIDO),
                'fecha' => now(),
            ]);
            $pedido->detalles()->createMany($lineas);

            return $pedido->load(self::RELACIONES);
        });
    }

    /**
     * Reemplazo completo, líneas incluidas. Los productos que ya estaban
     * conservan el precio que se le dio al cliente.
     *
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function actualizar(int $id, array $datos): Pedido
    {
        return DB::transaction(function () use ($id, $datos) {
            $pedido = $this->bloquear($id);
            $this->exigirEstado($pedido, 'Solo se pueden editar pedidos en estado Recibido.', Pedido::RECIBIDO);

            $venta = $pedido->esDeMostrador() ? $this->bloquearVenta($pedido->venta_id, 'pedido') : null;
            $lineas = $venta
                ? $this->lineasDeVenta($venta, $datos['detalles'], $pedido->id)
                : $this->lineasConPrecio($datos['detalles'], $pedido->detalles->pluck('precio_unitario', 'producto_id'));

            $campos = $this->campos($datos, $venta);
            if ($campos['direccion_cliente_id'] === null) {
                $this->quitarDeRuta($pedido); // retiro en tienda: no viaja en una ruta
            }
            $pedido->fill($campos);
            if ($pedido->isDirty('direccion_cliente_id') && $campos['direccion_cliente_id'] !== null
                && ($asignada = $this->entregaPendiente($pedido)?->ruta)) {
                $pedido->unsetRelation('direccion');
                $this->exigirMismaCiudad($pedido, $asignada, 'direccion_cliente_id');
            }
            $pedido->marcarEditado(); // aunque solo cambien las líneas
            $pedido->save();

            // Las líneas anteriores van a la papelera, una por una, con su auditoría.
            foreach ($pedido->detalles as $linea) {
                $linea->delete();
            }
            $pedido->detalles()->createMany($lineas);

            return $pedido->load(self::RELACIONES);
        });
    }

    /** Recibido → Preparando. Aparta los productos: salen del inventario. */
    public function preparar(int $id): Pedido
    {
        return $this->cambiar($id, function (Pedido $pedido) {
            $this->exigirRol($pedido, 'preparar');
            $this->exigirEstado($pedido, 'Solo se puede preparar un pedido recibido.', Pedido::RECIBIDO);

            if (! $pedido->esDeMostrador()) {
                $productos = Producto::whereKey($pedido->detalles->pluck('producto_id'))
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($pedido->detalles as $linea) {
                    $producto = $productos[$linea->producto_id] ?? null;
                    if (! $producto) {
                        $this->rechazar("El producto {$linea->producto?->nombre} ya no está disponible: edite el pedido.");
                    }
                    $this->inventario->registrar(
                        $producto, 'Salida por pedido', (float) $linea->cantidad, ['pedido_id' => $pedido->id], campoError: 'pedido',
                    );
                }
            }
            $pedido->update(['estado_pedido_id' => $this->estadoId(Pedido::PREPARANDO)]);
        });
    }

    /** Preparando → Recibido: se preparó por error. Los productos vuelven al inventario; la ruta se conserva. */
    public function regresar(int $id): Pedido
    {
        return $this->cambiar($id, function (Pedido $pedido) {
            $this->exigirRol($pedido, 'regresar');
            $this->exigirEstado($pedido, 'Solo vuelve a «Recibido» un pedido en preparación.', Pedido::PREPARANDO);
            $this->devolverProductos($pedido, 'Devolución por pedido no preparado');
            $pedido->update(['estado_pedido_id' => $this->estadoId(Pedido::RECIBIDO)]);
        });
    }

    /** Asigna una ruta programada, o la quita con null. También para volver a enviar un pedido no recibido. */
    public function asignarRuta(int $id, ?int $rutaId): Pedido
    {
        return DB::transaction(function () use ($id, $rutaId) {
            // Primero la ruta y luego el pedido: el mismo orden que al iniciar la ruta.
            $ruta = $rutaId === null ? null : Ruta::with('estado')->lockForUpdate()->findOrFail($rutaId);
            $pedido = $this->bloquear($id);
            $this->exigirRol($pedido, 'ruta');
            $this->exigirEstado($pedido, 'La ruta solo se cambia antes de que el pedido salga.', ...self::PUEDE_CAMBIAR_RUTA);

            if ($ruta && ! $pedido->esADomicilio()) {
                $this->rechazar('Un pedido para retirar en tienda no lleva ruta.', 'ruta_id');
            }
            if ($ruta && ! $ruta->tieneEstado(Ruta::PROGRAMADA)) {
                $this->rechazar('Elija una ruta programada.', 'ruta_id');
            }
            if ($this->entregaPendiente($pedido)?->ruta_id !== $ruta?->id) {
                if ($ruta) {
                    $this->exigirMismaCiudad($pedido, $ruta);
                }
                $this->quitarDeRuta($pedido);
                if ($ruta) {
                    $this->agregarARuta($pedido, $ruta);
                }
            }

            return $pedido->load(self::RELACIONES);
        });
    }

    /**
     * Crea una ruta programada (solo vehículo y fecha) y le asigna el pedido.
     * El personal se completa después en Rutas.
     *
     * @param  array{vehiculo_id:int, fecha:string}  $datos
     */
    public function asignarRutaNueva(int $id, array $datos): Pedido
    {
        return DB::transaction(function () use ($id, $datos) {
            $pedido = $this->bloquear($id);
            $this->exigirRol($pedido, 'ruta-nueva');
            $this->exigirEstado($pedido, 'La ruta solo se cambia antes de que el pedido salga.', ...self::PUEDE_CAMBIAR_RUTA);
            if (! $pedido->esADomicilio()) {
                $this->rechazar('Un pedido para retirar en tienda no lleva ruta.', 'vehiculo_id');
            }
            if ($falta = app(RutaQuery::class)->faltaPersonal($datos['fecha'])) {
                $this->rechazar($falta, 'fecha');
            }

            $ruta = app(RutaService::class)->crear([
                'vehiculo_id' => $datos['vehiculo_id'],
                'fecha' => $datos['fecha'],
                'observacion' => "Creada para el pedido {$pedido->codigo}.",
            ]);
            $this->quitarDeRuta($pedido);
            $this->agregarARuta($pedido, $ruta);

            return $pedido->load(self::RELACIONES);
        });
    }

    /**
     * Entregado. A domicilio: lo marca quien va en la ruta (repartidor o
     * conductor; basta con uno) mientras la ruta está en curso. En tienda: el
     * cajero o el bodeguero, cuando ya está preparado. Genera la venta si falta.
     */
    public function entregar(int $id): Pedido
    {
        return $this->cambiar($id, function (Pedido $pedido) {
            $this->exigirRol($pedido, 'entregar');
            $entrega = null;
            if ($pedido->esADomicilio()) {
                $entrega = $this->viajeEnCurso($pedido, 'Un pedido a domicilio se entrega cuando su ruta está en curso.');
            } else {
                $this->exigirEstado($pedido, 'Prepare el pedido antes de entregarlo.', Pedido::PREPARANDO);
            }

            $pedido->update([
                'venta_id' => $pedido->venta_id ?? $this->ventas->crearDesdePedido($pedido)->id,
                'estado_pedido_id' => $this->estadoId(Pedido::ENTREGADO),
                'fecha_entrega' => now(),
            ]);
            if ($entrega) {
                $this->cerrarViaje($entrega, Pedido::ENTREGADO);
            }
        });
    }

    /**
     * En ruta → No recibido: llegaron a la dirección y nadie lo recibió. Queda
     * sin entregar ni cobrar; los productos siguen apartados para enviarlo en
     * otra ruta (o cancelarlo y devolverlos).
     */
    public function noRecibido(int $id, ?string $observacion = null): Pedido
    {
        return $this->cambiar($id, function (Pedido $pedido) use ($observacion) {
            $this->exigirRol($pedido, 'no-recibido');
            $entrega = $this->viajeEnCurso($pedido, 'Solo se marca «No recibido» un pedido que va en camino.');

            $pedido->update(['estado_pedido_id' => $this->estadoId(Pedido::NO_RECIBIDO)]);
            $this->cerrarViaje($entrega, Pedido::NO_RECIBIDO, $observacion);
        });
    }

    /** Recibido, Preparando o No recibido → Cancelado. Si ya se había preparado, los productos regresan al inventario. */
    public function cancelar(int $id): Pedido
    {
        return $this->cambiar($id, function (Pedido $pedido) {
            $this->exigirEstado($pedido, 'Solo se puede cancelar un pedido que no ha salido o que no se recibió.', Pedido::RECIBIDO, Pedido::PREPARANDO, Pedido::NO_RECIBIDO);

            if ($pedido->tieneEstado(Pedido::PREPARANDO, Pedido::NO_RECIBIDO)) {
                $this->devolverProductos($pedido, 'Devolución por cancelación');
            }
            $this->quitarDeRuta($pedido);
            $pedido->update(['estado_pedido_id' => $this->estadoId(Pedido::CANCELADO)]);
        });
    }

    /** Solo recibidos o cancelados: los demás tienen productos fuera o son historial. */
    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $pedido = $this->bloquear($id);
            $this->exigirEstado($pedido, 'Solo se pueden eliminar pedidos recibidos o cancelados.', Pedido::RECIBIDO, Pedido::CANCELADO);
            $this->quitarDeRuta($pedido);
            if ($pedido->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar el pedido.');
            }
        });
    }

    /** Un pedido recibido vuelve a quedar pendiente: se comprueba que todavía pueda entregarse. */
    public function restaurar(int $id): Pedido
    {
        return DB::transaction(function () use ($id) {
            $pedido = Pedido::onlyTrashed()->with(['estado', 'detalles'])->lockForUpdate()->findOrFail($id);

            if ($pedido->tieneEstado(Pedido::RECIBIDO)) {
                if (! Cliente::whereKey($pedido->cliente_id)->exists()
                    || ($pedido->direccion_cliente_id && ! DireccionCliente::whereKey($pedido->direccion_cliente_id)->exists())) {
                    $this->rechazar('No se puede restaurar: su cliente o su dirección está en la papelera.');
                }
                if ($pedido->esDeMostrador()) {
                    // Mientras estuvo en la papelera, otro pedido pudo llevarse esos productos.
                    $pendiente = $this->pendientes($this->bloquearVenta($pedido->venta_id, 'pedido'));
                    if ($pedido->detalles->contains(fn ($d) => (float) $d->cantidad > ($pendiente[$d->producto_id] ?? 0))) {
                        $this->rechazar('No se puede restaurar: la venta ya no tiene esas cantidades por entregar.');
                    }
                }
            }
            if ($pedido->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar el pedido.');
            }

            return $pedido->load(self::RELACIONES);
        });
    }

    /**
     * Lo que falta por entregar de una venta: lo vendido menos lo que llevan
     * sus otros pedidos no cancelados.
     *
     * @return Collection<int, float> producto_id => cantidad
     */
    public function pendientes(Venta $venta, ?int $exceptoPedidoId = null): Collection
    {
        $asignado = DetallePedido::whereHas('pedido', fn ($p) => $p->where('venta_id', $venta->id)
            ->when($exceptoPedidoId, fn ($p) => $p->whereKeyNot($exceptoPedidoId))
            ->whereHas('estado', fn ($e) => $e->where('nombre', '!=', Pedido::CANCELADO)))
            ->get(['producto_id', 'cantidad'])
            ->groupBy('producto_id')->map(fn ($lineas) => (float) $lineas->sum('cantidad'));

        return $venta->detalles->groupBy('producto_id')
            ->map(fn ($lineas, $producto) => round((float) $lineas->sum('cantidad') - ($asignado[$producto] ?? 0), 2));
    }

    /** Estados en que todavía se le puede cambiar la ruta (no ha salido o volvió sin entregarse). */
    private const PUEDE_CAMBIAR_RUTA = [Pedido::RECIBIDO, Pedido::PREPARANDO, Pedido::NO_RECIBIDO];

    /** Viaje sin resultado (asignado o en camino), o null. */
    private function entregaPendiente(Pedido $pedido): ?EntregaRuta
    {
        return EntregaRuta::with('ruta.estado')->where('pedido_id', $pedido->id)->pendientes()
            ->lockForUpdate()->latest('id')->first();
    }

    /** Lo saca de la ruta programada a la que estaba asignado (el viaje va a la papelera, con su auditoría). */
    private function quitarDeRuta(Pedido $pedido): void
    {
        $entrega = $this->entregaPendiente($pedido);
        if ($entrega === null) {
            return;
        }
        if (! $entrega->ruta?->tieneEstado(Ruta::PROGRAMADA)) {
            $this->rechazar("El pedido ya salió en la ruta {$entrega->ruta?->codigo}: márquelo como entregado o no recibido.");
        }
        $entrega->delete();
    }

    /**
     * Una ruta va a una sola ciudad: el pedido tiene que ser de la misma ciudad
     * que los que ya lleva (sean de la misma venta o no).
     */
    private function exigirMismaCiudad(Pedido $pedido, Ruta $ruta, string $campo = 'ruta_id'): void
    {
        $destino = $ruta->direccionDeDestino($pedido->id);
        $direccion = $pedido->direccion;
        if ($destino && $direccion && $destino->ciudadComparable() !== $direccion->ciudadComparable()) {
            $this->rechazar("La ruta {$ruta->codigo} va a {$destino->ciudad} y este pedido es para {$direccion->ciudad}. "
                .'Una ruta lleva pedidos de una sola ciudad: elija otra ruta o cree una nueva.', $campo);
        }
    }

    /** unique(ruta_id, pedido_id) cuenta la papelera: si ya estuvo en esa ruta, se restaura. */
    private function agregarARuta(Pedido $pedido, Ruta $ruta): void
    {
        $anterior = EntregaRuta::withTrashed()->where('ruta_id', $ruta->id)->where('pedido_id', $pedido->id)->lockForUpdate()->first();
        if ($anterior === null) {
            EntregaRuta::create(['ruta_id' => $ruta->id, 'pedido_id' => $pedido->id]);

            return;
        }
        $anterior->restore();
        $anterior->update(['estado_pedido_id' => null, 'fecha_resultado' => null, 'observacion' => null]);
    }

    /**
     * El viaje que va en camino, con la ruta en curso. Un repartidor solo
     * marca los pedidos de una ruta en la que va.
     */
    private function viajeEnCurso(Pedido $pedido, string $mensaje): EntregaRuta
    {
        $this->exigirEstado($pedido, $mensaje, Pedido::EN_RUTA);
        $entrega = $this->entregaPendiente($pedido);
        if (! $entrega?->ruta?->tieneEstado(Ruta::EN_CURSO)) {
            $this->rechazar($mensaje);
        }
        $usuario = Auth::user();
        if ($usuario?->esRepartidor() && ! $entrega->ruta->llevaA($usuario->empleado_id)) {
            throw new AuthorizationException('Solo quien va en la ruta '.$entrega->ruta->codigo.' puede marcar este pedido.');
        }

        return $entrega;
    }

    /** Anota el resultado del viaje y, si era el último de la ruta, la ruta pasa a «De regreso». */
    private function cerrarViaje(EntregaRuta $entrega, string $resultado, ?string $observacion = null): void
    {
        $entrega->update([
            'estado_pedido_id' => $this->estadoId($resultado),
            'fecha_resultado' => now(),
            'observacion' => $observacion,
        ]);
        app(RutaService::class)->marcarRegresoSiTermino($entrega->ruta_id);
    }

    private function exigirRol(Pedido $pedido, string $accion): void
    {
        if (! $pedido->rolPuede(Auth::user(), $accion)) {
            throw new AuthorizationException(match ($accion) {
                'preparar', 'regresar' => 'Los pedidos a domicilio los prepara bodega.',
                'entregar' => $pedido->esADomicilio() ? 'Un pedido a domicilio lo marca quien va en la ruta.' : 'Su rol no entrega pedidos en tienda.',
                'no-recibido' => 'Solo quien va en la ruta marca un pedido como no recibido.',
                default => 'Las rutas las asigna bodega.',
            });
        }
    }

    /** @param  \Closure(Pedido): void  $accion */
    private function cambiar(int $id, \Closure $accion): Pedido
    {
        return DB::transaction(function () use ($id, $accion) {
            $pedido = $this->bloquear($id);
            $accion($pedido);

            return $pedido->load(self::RELACIONES);
        });
    }

    /**
     * Campos comunes de crear y editar, con el cliente y la dirección comprobados.
     *
     * @return array<string, mixed>
     */
    /** Regresa al inventario lo que se apartó al preparar (los de una venta nunca salieron por el pedido). */
    private function devolverProductos(Pedido $pedido, string $motivo): void
    {
        if ($pedido->esDeMostrador()) {
            return;
        }
        $productos = Producto::withTrashed()->whereKey($pedido->detalles->pluck('producto_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach ($pedido->detalles as $linea) {
            $this->inventario->registrar(
                $productos[$linea->producto_id], $motivo, (float) $linea->cantidad, ['pedido_id' => $pedido->id],
            );
        }
    }

    private function campos(array $datos, ?Venta $venta): array
    {
        $clienteId = $venta?->cliente_id ?? $datos['cliente_id'] ?? null;
        if ($clienteId === null) {
            $this->rechazar('La venta fue a consumidor final: elija quién recibe el pedido.', 'cliente_id');
        }
        // Se bloquean para que nadie los envíe a la papelera mientras se guarda el pedido.
        if (! Cliente::whereKey($clienteId)->lockForUpdate()->first()) {
            $this->rechazar('El cliente está en la papelera.', 'cliente_id');
        }
        $direccionId = $datos['direccion_cliente_id'] ?? null;
        if ($direccionId !== null && ! DireccionCliente::whereKey($direccionId)->where('cliente_id', $clienteId)->lockForUpdate()->first()) {
            $this->rechazar('La dirección no pertenece a este cliente.', 'direccion_cliente_id');
        }

        return [
            'cliente_id' => $clienteId,
            'tipo_entrega_id' => $datos['tipo_entrega_id'],
            'metodo_pago_id' => $venta ? null : $datos['metodo_pago_id'],
            'direccion_cliente_id' => $direccionId,
            'costo_envio' => $datos['costo_envio'] ?? 0,
            'fecha_entrega_estimada' => $datos['fecha_entrega_estimada'] ?? null,
            'observacion' => $datos['observacion'] ?? null,
        ];
    }

    /**
     * Pedido que se paga al recibir: precio de venta vigente, o el ya pactado.
     *
     * @param  list<array{producto_id:int,cantidad:numeric-string|float}>  $lineas
     * @return list<array<string, mixed>>
     */
    private function lineasConPrecio(array $lineas, ?Collection $pactados = null): array
    {
        $precios = Producto::whereKey(array_column($lineas, 'producto_id'))->pluck('precio_venta', 'id');

        return array_map(fn ($linea) => [
            'producto_id' => $linea['producto_id'],
            'cantidad' => $linea['cantidad'],
            'precio_unitario' => $pactados[$linea['producto_id']] ?? $precios[$linea['producto_id']],
        ], $lineas);
    }

    /**
     * Pedido de mostrador: solo productos de la venta y hasta lo que falta por entregar.
     *
     * @param  list<array{producto_id:int,cantidad:numeric-string|float}>  $lineas
     * @return list<array<string, mixed>>
     */
    private function lineasDeVenta(Venta $venta, array $lineas, ?int $exceptoPedidoId = null): array
    {
        $pendiente = $this->pendientes($venta, $exceptoPedidoId);
        $precios = $venta->detalles->pluck('precio_unitario', 'producto_id');

        foreach ($lineas as $i => $linea) {
            $producto = $linea['producto_id'];
            if (! isset($precios[$producto])) {
                $this->rechazar('El producto no está en la venta.', "detalles.$i.producto_id");
            }
            if ((float) $linea['cantidad'] > $pendiente[$producto]) {
                $this->rechazar('Solo faltan por entregar '.max(0, $pendiente[$producto]).'.', "detalles.$i.cantidad");
            }
            $lineas[$i]['precio_unitario'] = $precios[$producto];
        }

        return $lineas;
    }

    private function bloquearVenta(int $id, string $campoError = 'venta_id'): Venta
    {
        $venta = Venta::with(['estado', 'detalles'])->lockForUpdate()->find($id);
        if (! $venta?->estaPagada()) {
            $this->rechazar('La venta está anulada: no se puede entregar.', $campoError);
        }

        return $venta;
    }

    private function bloquear(int $id): Pedido
    {
        return Pedido::with(['estado', 'tipoEntrega', 'metodoPago', 'detalles.producto'])->lockForUpdate()->findOrFail($id);
    }

    private function exigirEstado(Pedido $pedido, string $mensaje, string ...$estados): void
    {
        if (! $pedido->tieneEstado(...$estados)) {
            $this->rechazar($mensaje);
        }
    }

    private function rechazar(string $mensaje, string $campo = 'pedido'): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }

    private function estadoId(string $nombre): int
    {
        return EstadoPedido::where('nombre', $nombre)->firstOrFail()->id;
    }

    /** PED-000001, PED-000002… El unique de "codigo" protege ante cualquier choque. */
    private function siguienteCodigo(): string
    {
        $ultimo = Pedido::withTrashed()->lockForUpdate()->orderByDesc('id')->value('codigo');
        $numero = $ultimo ? ((int) substr($ultimo, 4)) + 1 : 1;

        return 'PED-'.str_pad((string) $numero, 6, '0', STR_PAD_LEFT);
    }
}
