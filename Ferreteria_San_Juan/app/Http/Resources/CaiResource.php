<?php

namespace App\Http\Resources;

use App\Models\Cai;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cai
 */
class CaiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'establecimiento' => $this->establecimiento,
            'punto_emision' => $this->punto_emision,
            'tipo_documento' => $this->tipo_documento,
            'rango_inicial' => $this->rango_inicial,
            'rango_final' => $this->rango_final,
            'fecha_limite_emision' => $this->fecha_limite_emision?->toDateString(),
            'activo' => $this->activo,
            'situacion' => $this->situacion(),
            'ultimo_correlativo' => $this->ultimoCorrelativo(),
            'usados' => $this->usados(),
            'disponibles' => $this->disponibles(),
            'siguiente_numero' => $this->disponibles() > 0
                ? $this->numero(($this->ultimoCorrelativo() ?? $this->rango_inicial - 1) + 1)
                : null,
            'aviso' => $this->aviso(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
