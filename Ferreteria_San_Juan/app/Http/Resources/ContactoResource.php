<?php

namespace App\Http\Resources;

use App\Models\ContactoEmpresa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ContactoEmpresa
 */
class ContactoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cargo' => $this->cargo ? ['id' => $this->cargo->id, 'nombre' => $this->cargo->nombre] : null,
            'persona' => [
                'id' => $this->persona->id,
                'nombre' => $this->persona->nombreCompleto(),
                'dni' => $this->persona->dni,
                'correo' => $this->persona->correo,
                'telefonos' => $this->persona->telefonos->pluck('numero'),
            ],
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
