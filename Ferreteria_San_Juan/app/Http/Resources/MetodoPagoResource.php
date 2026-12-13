<?php

namespace App\Http\Resources;

use App\Models\MetodoPago;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MetodoPago
 */
class MetodoPagoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'es_efectivo' => $this->esEfectivo(),
            'pide' => $this->esEfectivo() ? 'monto_recibido' : 'referencia_pago',
            'ventas' => $this->whenCounted('ventas'),
            'pedidos' => $this->whenCounted('pedidos'),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
