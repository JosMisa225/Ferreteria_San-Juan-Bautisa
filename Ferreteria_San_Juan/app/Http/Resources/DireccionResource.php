<?php

namespace App\Http\Resources;

use App\Models\DireccionCliente;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DireccionCliente
 */
class DireccionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cliente' => $this->cliente ? [
                'id' => $this->cliente->id,
                'nombre' => $this->cliente->nombreMostrar(),
                'documento' => $this->cliente->documento(),
            ] : null,
            'direccion' => $this->direccion,
            'referencia' => $this->referencia,
            'ciudad' => $this->ciudad,
            'texto' => $this->textoCompleto(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
