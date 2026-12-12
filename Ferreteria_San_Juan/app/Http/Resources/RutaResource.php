<?php

namespace App\Http\Resources;

use App\Models\Ruta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Ruta
 */
class RutaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'estado' => ['id' => $this->estado_ruta_id, 'nombre' => $this->estado?->nombre],
            'vehiculo' => [
                'id' => $this->vehiculo_id,
                'placa' => $this->vehiculo?->placa,
                'descripcion' => $this->vehiculo?->descripcion(),
            ],
            'fecha' => $this->fecha?->toDateString(),
            'hora_salida' => $this->hora_salida?->toIso8601String(),
            'hora_regreso' => $this->hora_regreso?->toIso8601String(),
            'observacion' => $this->observacion,
            'personal' => $this->personal->map(fn ($p) => [
                'empleado_id' => $p->empleado_id,
                'nombre' => $p->nombreEmpleado(),
                'rol' => ['id' => $p->rol_ruta_id, 'nombre' => $p->rol?->nombre],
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
