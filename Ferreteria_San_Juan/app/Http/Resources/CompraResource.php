<?php

namespace App\Http\Resources;

use App\Models\Compra;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Compra
 */
class CompraResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $total = $this->relationLoaded('detalles') ? $this->calcularTotal() : (float) ($this->total_calculado ?? 0);

        return [
            'id' => $this->id,
            'proveedor' => $this->proveedor ? [
                'id' => $this->proveedor->id,
                'razon_social' => $this->proveedor->empresa?->razon_social,
                'rtn' => $this->proveedor->empresa?->rtn,
            ] : null,
            'empleado' => $this->empleado ? [
                'id' => $this->empleado->id,
                'nombre' => $this->empleado->persona?->nombreCompleto(),
            ] : null,
            'numero_factura_proveedor' => $this->numero_factura_proveedor,
            'fecha' => $this->fecha?->toIso8601String(),
            'observacion' => $this->observacion,
            'lineas' => $this->detalles_count ?? $this->whenLoaded('detalles', fn () => $this->detalles->count()),
            'total' => number_format($total, 2, '.', ''),
            'detalles' => $this->whenLoaded('detalles', fn () => $this->detalles->map(fn ($d) => [
                'id' => $d->id,
                'producto' => $d->producto ? ['id' => $d->producto->id, 'codigo' => $d->producto->codigo, 'nombre' => $d->producto->nombre] : null,
                'cantidad' => $d->cantidad,
                'costo_unitario' => $d->costo_unitario,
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
