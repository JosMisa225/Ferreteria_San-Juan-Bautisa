<?php

namespace App\Http\Resources;

use App\Models\Cotizacion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cotizacion
 */
class CotizacionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $total = $this->relationLoaded('detalles') ? $this->calcularTotal() : (float) $this->total;

        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'cliente' => $this->cliente ? [
                'id' => $this->cliente->id,
                'tipo' => $this->cliente->tipo(),
                'nombre' => $this->cliente->nombreMostrar(),
                'documento' => $this->cliente->documento(),
            ] : null,
            'empleado' => $this->whenLoaded('empleado', fn () => $this->empleado ? [
                'id' => $this->empleado->id,
                'nombre' => trim(($this->empleado->persona?->nombre ?? '').' '.($this->empleado->persona?->apellido ?? '')),
            ] : null),
            'estado' => $this->estado ? ['id' => $this->estado->id, 'nombre' => $this->estado->nombre] : null,
            'fecha' => $this->fecha?->toDateString(),
            'fecha_vencimiento' => $this->fecha_vencimiento?->toDateString(),
            'observacion' => $this->observacion,
            'total' => number_format($total, 2, '.', ''), // subtotal cotizado, sin ISV
            'impuesto' => number_format(Cotizacion::impuestoDe($total), 2, '.', ''),
            'total_con_isv' => number_format(Cotizacion::conIsv($total), 2, '.', ''),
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
