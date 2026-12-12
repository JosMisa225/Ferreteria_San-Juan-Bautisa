<?php

namespace App\Http\Resources;

use App\Models\MovimientoInventario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MovimientoInventario
 */
class MovimientoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fecha' => $this->fecha?->toIso8601String(),
            'producto' => $this->producto ? [
                'id' => $this->producto->id,
                'codigo' => $this->producto->codigo,
                'nombre' => $this->producto->nombre,
                'unidad' => $this->producto->unidadMedida?->abreviatura,
            ] : null,
            'tipo' => $this->tipo ? ['id' => $this->tipo->id, 'nombre' => $this->tipo->nombre, 'naturaleza' => $this->tipo->naturaleza] : null,
            'cantidad' => $this->cantidad,
            'cantidad_con_signo' => number_format($this->cantidadConSigno(), 2, '.', ''),
            // Existencia que quedó después del movimiento (solo al filtrar por producto).
            'saldo' => $this->when(isset($this->saldo), fn () => number_format((float) $this->saldo, 2, '.', '')),
            'origen' => [
                'texto' => $this->origen(),
                'compra_id' => $this->compra_id,
                'venta_id' => $this->venta_id,
                'pedido_id' => $this->pedido_id,
            ],
            'ajuste_manual' => $this->esAjusteManual(),
            'observacion' => $this->observacion,
            'empleado' => $this->empleado ? ['id' => $this->empleado->id, 'nombre' => $this->empleado->persona?->nombreCompleto()] : null,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
