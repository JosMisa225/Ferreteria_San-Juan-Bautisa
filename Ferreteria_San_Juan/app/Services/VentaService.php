<?php

namespace App\Services;

use App\Models\AnulacionVenta;
use App\Models\Cai;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\EstadoCotizacion;
use App\Models\EstadoVenta;
use App\Models\Factura;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de ventas (SSR y API). Cada operación es una sola transacción:
 * venta, líneas, salida de inventario, factura y cotización convertida se
 * guardan todas o ninguna.
 */
class VentaService
{
    public const RELACIONES = [
        'cliente.persona', 'cliente.empresa', 'empleado.persona', 'metodoPago', 'estado',
        'cotizacion', 'factura.cai', 'detalles.producto.unidadMedida', 'anulacion',
    ];

    public function __construct(private InventarioService $inventario) {}

    /**
     * Venta directa (líneas del formulario, al precio de venta actual) o
     * conversión de una cotización (sus líneas, al precio cotizado).
     *
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function crear(array $datos): Venta
    {
        return DB::transaction(function () use ($datos) {
            $cotizacion = null;

            if (! empty($datos['cotizacion_id'])) {
                $cotizacion = Cotizacion::with(['estado', 'detalles'])->lockForUpdate()->findOrFail($datos['cotizacion_id']);
                $this->exigirConvertible($cotizacion);
                $clienteId = $cotizacion->cliente_id;
                $lineas = $cotizacion->detalles->map(fn ($d) => [
                    'producto_id' => $d->producto_id,
                    'cantidad' => (float) $d->cantidad,
                    'precio_unitario' => (float) $d->precio_unitario,
                ])->all();
            } else {
                $clienteId = $datos['cliente_id'] ?? null;
                $lineas = $datos['detalles'];
            }

            $productos = $this->bloquearProductos($lineas, $cotizacion !== null);

            // El precio lo pone el servidor: precio de venta vigente o el cotizado.
            $subtotal = 0.0;
            foreach ($lineas as $i => $linea) {
                $lineas[$i]['precio_unitario'] ??= (float) $productos[$linea['producto_id']]->precio_venta;
                $subtotal += round((float) $linea['cantidad'] * $lineas[$i]['precio_unitario'], 2);
            }
            $subtotal = round($subtotal, 2);
            $impuesto = round($subtotal * (float) config('ferreteria.isv'), 2);
            $total = round($subtotal + $impuesto, 2);

            $venta = Venta::create([
                'cliente_id' => $clienteId,
                'empleado_id' => Auth::user()->empleado_id,
                'estado_venta_id' => $this->estadoId(Venta::PAGADA),
                'cotizacion_id' => $cotizacion?->id,
                'fecha' => now(),
                'subtotal' => $subtotal,
                'impuesto' => $impuesto,
                'total' => $total,
                ...$this->cobro($datos, $total),
                'observacion' => $datos['observacion'] ?? null,
            ]);

            foreach ($lineas as $i => $linea) {
                $venta->detalles()->create($linea);
                $this->inventario->registrar(
                    $productos[$linea['producto_id']],
                    'Salida por venta',
                    (float) $linea['cantidad'],
                    ['venta_id' => $venta->id],
                    campoError: $cotizacion ? 'cotizacion_id' : "detalles.{$i}.cantidad",
                );
            }

            if ($cotizacion) {
                $cotizacion->update([
                    'estado_cotizacion_id' => EstadoCotizacion::where('nombre', Cotizacion::VENDIDA)->firstOrFail()->id,
                ]);
            }

            $this->emitirFactura($venta);

            return $venta->load(self::RELACIONES);
        });
    }

    /**
     * Venta de un pedido que se paga al recibirlo, con los precios del pedido.
     * No descuenta inventario: ya salió al preparar el pedido. Debe llamarse
     * dentro de la transacción que entrega el pedido.
     */
    public function crearDesdePedido(Pedido $pedido): Venta
    {
        $total = $pedido->totalProductos();
        // En efectivo, «paga con» del pedido (o el monto exacto si no se anotó).
        // Con tarjeta o transferencia la referencia se puede anotar después al editar la venta.
        $efectivo = $pedido->metodoPago?->esEfectivo() ?? false;

        $venta = Venta::create([
            'cliente_id' => $pedido->cliente_id,
            'empleado_id' => Auth::user()->empleado_id,
            'metodo_pago_id' => $pedido->metodo_pago_id,
            'estado_venta_id' => $this->estadoId(Venta::PAGADA),
            'fecha' => now(),
            'subtotal' => $pedido->subtotal(),
            'impuesto' => $pedido->impuesto(),
            'total' => $total,
            'monto_recibido' => $efectivo ? $total : null, // se cobró el total al entregar
        ]);
        foreach ($pedido->detalles as $linea) {
            $venta->detalles()->create($linea->only(['producto_id', 'cantidad', 'precio_unitario']));
        }
        $this->emitirFactura($venta);

        return $venta;
    }

    /**
     * Se corrige el cobro (método, monto recibido o referencia) y la
     * observación. Las líneas y los montos no cambian: ya movieron el
     * inventario y la factura se emitió con su correlativo (para eso se anula).
     *
     * @param  array{metodo_pago_id:int, monto_recibido?:float|string|null, referencia_pago?:string|null, observacion?:string|null}  $datos
     */
    public function actualizar(int $id, array $datos): Venta
    {
        return DB::transaction(function () use ($id, $datos) {
            $venta = Venta::with('estado')->lockForUpdate()->findOrFail($id);
            $this->exigirPagada($venta, 'Solo se puede editar una venta pagada.');

            $venta->update([
                ...$this->cobro($datos, (float) $venta->total),
                'observacion' => $datos['observacion'] ?? null,
            ]);

            return $venta->load(self::RELACIONES);
        });
    }

    /**
     * Campos de cobro según el método: en efectivo guarda con cuánto pagó (debe
     * alcanzar para el total); con otro método, la referencia.
     *
     * @param  array<string, mixed>  $datos
     * @return array{metodo_pago_id:int, monto_recibido:?float, referencia_pago:?string}
     */
    private function cobro(array $datos, float $total): array
    {
        $metodo = MetodoPago::findOrFail($datos['metodo_pago_id']);

        if (! $metodo->esEfectivo()) {
            return ['metodo_pago_id' => $metodo->id, 'monto_recibido' => null, 'referencia_pago' => $datos['referencia_pago'] ?? null];
        }

        $recibido = round((float) ($datos['monto_recibido'] ?? 0), 2);
        if ($recibido < $total) {
            throw ValidationException::withMessages([
                'monto_recibido' => 'El monto recibido (L '.number_format($recibido, 2).') no alcanza para el total de L '.number_format($total, 2).'.',
            ]);
        }

        return ['metodo_pago_id' => $metodo->id, 'monto_recibido' => $recibido, 'referencia_pago' => null];
    }

    /** Pasa la venta a Anulada y devuelve sus productos al inventario. */
    public function anular(int $id, string $motivo): Venta
    {
        return DB::transaction(function () use ($id, $motivo) {
            $venta = Venta::with(['estado', 'detalles'])->lockForUpdate()->findOrFail($id);
            $this->exigirPagada($venta, 'La venta ya está anulada.');

            if ($venta->pedidos()->abiertos()->exists()) {
                throw ValidationException::withMessages([
                    'venta' => 'La venta tiene pedidos pendientes de entrega: cancélelos antes de anularla.',
                ]);
            }

            $venta->update(['estado_venta_id' => $this->estadoId(Venta::ANULADA)]);
            AnulacionVenta::create(['venta_id' => $venta->id, 'motivo' => $motivo]);

            $productos = Producto::withTrashed()->whereIn('id', $venta->detalles->pluck('producto_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($venta->detalles as $linea) {
                $this->inventario->registrar(
                    $productos[$linea->producto_id], 'Devolución por anulación', (float) $linea->cantidad, ['venta_id' => $venta->id],
                );
            }

            return $venta->load(self::RELACIONES);
        });
    }

    /** Solo ventas anuladas: una pagada debe anularse primero (devuelve el inventario). */
    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $venta = Venta::with('estado')->lockForUpdate()->findOrFail($id);
            if ($venta->estaPagada()) {
                throw ValidationException::withMessages([
                    'venta' => 'Anule la venta antes de enviarla a la papelera.',
                ]);
            }
            if ($venta->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar la venta.');
            }
        });
    }

    public function restaurar(int $id): Venta
    {
        return DB::transaction(function () use ($id) {
            $venta = Venta::onlyTrashed()->lockForUpdate()->findOrFail($id);
            if ($venta->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar la venta.');
            }

            return $venta->load(self::RELACIONES);
        });
    }

    /**
     * Bloquea los productos en orden de id (evita bloqueos cruzados entre ventas).
     *
     * @param  list<array{producto_id:int}>  $lineas
     * @return Collection<int, Producto>
     */
    private function bloquearProductos(array $lineas, bool $desdeCotizacion)
    {
        $ids = array_column($lineas, 'producto_id');
        $productos = Producto::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($lineas as $i => $linea) {
            if (! isset($productos[$linea['producto_id']])) {
                throw ValidationException::withMessages([
                    $desdeCotizacion ? 'cotizacion_id' : "detalles.{$i}.producto_id" => 'Un producto de la venta ya no está disponible.',
                ]);
            }
        }

        return $productos;
    }

    private function exigirConvertible(Cotizacion $cotizacion): void
    {
        if (! $cotizacion->sePuedeConvertir()) {
            throw ValidationException::withMessages([
                'cotizacion_id' => $cotizacion->fecha_vencimiento?->lt(today()) && in_array($cotizacion->estado?->nombre, Cotizacion::VIGENTES, true)
                    ? 'La cotización está vencida.'
                    : 'Solo se pueden vender cotizaciones Pendientes o Aprobadas.',
            ]);
        }
        if (! Cliente::whereKey($cotizacion->cliente_id)->exists()) {
            throw ValidationException::withMessages([
                'cotizacion_id' => 'El cliente de la cotización está eliminado.',
            ]);
        }
    }

    private function exigirPagada(Venta $venta, string $mensaje): void
    {
        if (! $venta->estaPagada()) {
            throw ValidationException::withMessages(['venta' => $mensaje]);
        }
    }

    private function estadoId(string $nombre): int
    {
        return EstadoVenta::where('nombre', $nombre)->firstOrFail()->id;
    }

    /**
     * Emite la factura con el siguiente correlativo del CAI vigente.
     * Si no hay CAI vigente o se agotó su rango, la venta queda sin factura.
     */
    private function emitirFactura(Venta $venta): ?Factura
    {
        $cai = Cai::vigenteParaFacturar()->orderBy('id')->lockForUpdate()->first();
        if (! $cai) {
            return null;
        }

        $ultimo = Factura::withTrashed()->where('cai_id', $cai->id)->max('correlativo');
        $correlativo = $ultimo ? $ultimo + 1 : $cai->rango_inicial;
        if ($correlativo > $cai->rango_final) {
            return null;
        }

        return Factura::create([
            'venta_id' => $venta->id,
            'cai_id' => $cai->id,
            'correlativo' => $correlativo,
            'fecha_emision' => now(),
        ]);
    }
}
