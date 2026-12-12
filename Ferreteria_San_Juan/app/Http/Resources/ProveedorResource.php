<?php

namespace App\Http\Resources;

use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Proveedor
 */
class ProveedorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $empresa = $this->empresa;

        return [
            'id' => $this->id,
            'empresa' => [
                'id' => $empresa->id,
                'razon_social' => $empresa->razon_social,
                'rtn' => $empresa->rtn,
                'correo' => $empresa->correo,
                'direccion' => $empresa->direccion,
            ],
            'telefonos' => $empresa->telefonos->pluck('numero'),
            'es_cliente' => $empresa->cliente !== null,
            'contactos_count' => $this->whenCounted('contactos'),
            'contactos' => $this->whenLoaded('contactos', fn () => ContactoResource::collection($this->contactos)),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
