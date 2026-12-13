<?php

namespace App\Http\Resources;

use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Vehiculo
 */
class VehiculoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'placa' => $this->placa,
            'tipo' => ['id' => $this->modelo?->tipo_vehiculo_id, 'nombre' => $this->tipoNombre()],
            'marca' => ['id' => $this->modelo?->marca_vehiculo_id, 'nombre' => $this->modelo?->marca?->nombre],
            'modelo' => ['id' => $this->modelo_vehiculo_id, 'nombre' => $this->modelo?->nombre],
            'anio' => $this->anio,
            'color' => $this->color,
            'descripcion' => $this->descripcion(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
