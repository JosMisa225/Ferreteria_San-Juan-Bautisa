<?php

namespace App\Http\Resources;

use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Venta
 */
class VentaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'factura' => $this->factura ? [
                'numero' => $this->factura->numero(),
                'cai' => $this->factura->cai->codigo,
                'fecha_emision' => $this->factura->fecha_emision?->toIso8601String(),
            ] : null,
            'cliente' => $this->cliente ? [
                'id' => $this->cliente->id,
                'tipo' => $this->cliente->tipo(),
                'nombre' => $this->cliente->nombreMostrar(),
                'documento' => $this->cliente->documento(),
            ] : null, // null = consumidor final
            'empleado' => $this->whenLoaded('empleado', fn () => $this->empleado ? [
                'id' => $this->empleado->id,
                'nombre' => $this->empleado->persona?->nombreCompleto() ?? '',
            ] : null),
            'metodo_pago' => $this->metodoPago ? ['id' => $this->metodoPago->id, 'nombre' => $this->metodoPago->nombre] : null,
            'estado' => $this->estado ? ['id' => $this->estado->id, 'nombre' => $this->estado->nombre] : null,
            'cotizacion' => $this->cotizacion ? ['id' => $this->cotizacion->id, 'codigo' => $this->cotizacion->codigo] : null,
            'fecha' => $this->fecha?->toIso8601String(),
            'subtotal' => $this->subtotal,
            'impuesto' => $this->impuesto,
            'total' => $this->total,
            'monto_recibido' => $this->monto_recibido, // solo efectivo
            'cambio' => $this->cambio() === null ? null : number_format($this->cambio(), 2, '.', ''),
            'referencia_pago' => $this->referencia_pago, // tarjeta o transferencia
            'observacion' => $this->observacion,
            'anulacion' => $this->whenLoaded('anulacion', fn () => $this->anulacion ? [
                'motivo' => $this->anulacion->motivo,
                'anulada_por' => $this->anulacion->created_by,
                'fecha' => $this->anulacion->created_at?->toIso8601String(),
            ] : null),
            'detalles' => $this->whenLoaded('detalles', fn () => $this->detalles->map(fn ($d) => [
                'id' => $d->id,
                'producto' => $d->producto ? ['id' => $d->producto->id, 'codigo' => $d->producto->codigo, 'nombre' => $d->producto->nombre] : null,
                'cantidad' => $d->cantidad,
                'precio_unitario' => $d->precio_unitario,
                'subtotal' => number_format($d->subtotal(), 2, '.', ''),
            ])),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
