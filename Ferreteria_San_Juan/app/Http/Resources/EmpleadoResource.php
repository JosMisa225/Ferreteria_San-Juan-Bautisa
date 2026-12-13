<?php

namespace App\Http\Resources;

use App\Models\Empleado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Empleado
 */
class EmpleadoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'persona' => $this->persona ? [
                'id' => $this->persona->id,
                'dni' => $this->persona->dni,
                'primer_nombre' => $this->persona->primer_nombre,
                'segundo_nombre' => $this->persona->segundo_nombre,
                'primer_apellido' => $this->persona->primer_apellido,
                'segundo_apellido' => $this->persona->segundo_apellido,
                'nombre_completo' => $this->persona->nombreCompleto(),
                'fecha_nacimiento' => $this->persona->fecha_nacimiento?->toDateString(),
                'nombre_completo' => $this->persona->nombreCompleto(),
                'sexo' => $this->persona->sexo,
                'correo' => $this->persona->correo,
            ] : null,
            'cargo' => $this->cargo ? ['id' => $this->cargo->id, 'nombre' => $this->cargo->nombre] : null,
            'fecha_contratacion' => $this->fecha_contratacion?->toDateString(),
            // Nunca se expone la contraseña ni los tokens.
            'cuenta' => $this->usuario ? [
                'id' => $this->usuario->id,
                'usuario' => $this->usuario->name,
                'email' => $this->usuario->email,
                'rol' => $this->usuario->rol ? ['id' => $this->usuario->rol->id, 'nombre' => $this->usuario->rol->nombre] : null,
                'activa' => ! $this->trashed(),
            ] : null,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
