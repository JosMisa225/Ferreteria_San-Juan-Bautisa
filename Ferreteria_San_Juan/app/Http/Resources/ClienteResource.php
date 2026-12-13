<?php

namespace App\Http\Resources;

use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cliente
 */
class ClienteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo(),
            'nombre' => $this->nombreMostrar(),
            'documento' => $this->documento(),
            'persona' => $this->persona ? [
                ...$this->persona->only(['id', 'dni', 'rtn', 'primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'sexo', 'correo']),
                'nombre_completo' => $this->persona->nombreCompleto(),
                'fecha_nacimiento' => $this->persona->fecha_nacimiento?->toDateString(),
            ] : null,
            'empresa' => $this->empresa ? $this->empresa->only(['id', 'razon_social', 'rtn', 'correo', 'direccion']) : null,
            'telefonos' => $this->numerosTelefono(),
            'direcciones' => $this->whenLoaded('direcciones', fn () => $this->direcciones->map->only(['id', 'direccion', 'referencia', 'ciudad'])),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
