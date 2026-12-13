<?php

namespace App\Http\Resources;

use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pedido
 */
class PedidoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $monto = fn (float $valor) => number_format($valor, 2, '.', '');

        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'estado' => ['id' => $this->estado_pedido_id, 'nombre' => $this->estado?->nombre],
            'desde_venta' => $this->desde_venta, // true: entrega de una venta ya pagada
            'tipo_entrega' => ['id' => $this->tipo_entrega_id, 'nombre' => $this->tipoEntrega?->nombre],
            'cliente' => [
                'id' => $this->cliente_id,
                'nombre' => $this->cliente?->nombreMostrar(),
                'documento' => $this->cliente?->documento(),
            ],
            'direccion' => $this->direccion ? ['id' => $this->direccion->id, 'texto' => $this->direccion->textoCompleto()] : null,
            // Ruta actual (último viaje) y el historial de viajes con su resultado.
            'ruta' => $this->ruta ? ['id' => $this->ruta->id, 'codigo' => $this->ruta->codigo, 'fecha' => $this->ruta->fecha?->toDateString()] : null,
            'entregas' => $this->whenLoaded('entregas', fn () => $this->entregas->map(fn ($e) => [
                'ruta' => ['id' => $e->ruta_id, 'codigo' => $e->ruta?->codigo],
                'resultado' => $e->resultado?->nombre, // null: asignado o en camino
                'fecha_resultado' => $e->fecha_resultado?->toIso8601String(),
                'observacion' => $e->observacion,
            ])->values()),
            'venta_id' => $this->venta_id,
            'metodo_pago' => $this->metodoPago ? ['id' => $this->metodoPago->id, 'nombre' => $this->metodoPago->nombre] : null,
            'empleado' => $this->whenLoaded('empleado', fn () => [
                'id' => $this->empleado_id,
                'nombre' => $this->empleado?->persona?->nombreCompleto() ?? '',
            ]),
            'fecha' => $this->fecha?->toIso8601String(),
            'fecha_entrega_estimada' => $this->fecha_entrega_estimada?->toIso8601String(),
            'fecha_entrega' => $this->fecha_entrega?->toIso8601String(),
            'subtotal' => $monto($this->subtotal()),
            'impuesto' => $monto($this->impuesto()),
            'costo_envio' => $this->costo_envio,
            'total_a_cobrar' => $monto($this->totalACobrar()),
            'observacion' => $this->observacion,
            'detalles' => $this->detalles->map(fn ($d) => [
                'id' => $d->id,
                'producto_id' => $d->producto_id,
                'producto' => $d->relationLoaded('producto') ? ['codigo' => $d->producto?->codigo, 'nombre' => $d->producto?->nombre] : null,
                'cantidad' => $d->cantidad,
                'precio_unitario' => $d->precio_unitario,
                'subtotal' => $monto($d->subtotal()),
            ])->values(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
