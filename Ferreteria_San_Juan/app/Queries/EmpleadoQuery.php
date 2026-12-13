<?php

namespace App\Queries;

use App\Models\Empleado;
use App\Models\Persona;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de empleados (SSR y API).
 */
class EmpleadoQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Empleado::query()->with(['persona', 'cargo', 'usuario.rol']);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Cada palabra debe coincidir con nombre, apellido, DNI, correo o la cuenta.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(fn ($q) => $q
                ->whereHas('persona', fn ($p) => $p->withTrashed()->where(fn ($p) => $p->where('primer_nombre', 'like', $texto)->orWhere('segundo_nombre', 'like', $texto)
                    ->orWhere('primer_apellido', 'like', $texto)->orWhere('segundo_apellido', 'like', $texto)->orWhere('dni', 'like', $texto)->orWhere('correo', 'like', $texto)))
                ->orWhereHas('usuario', fn ($u) => $u->where('name', 'like', $texto)->orWhere('email', 'like', $texto)));
        }

        if (! empty($filtros['cargo_id'])) {
            $consulta->where('cargo_id', $filtros['cargo_id']);
        }
        if (! empty($filtros['rol_id'])) {
            $consulta->whereHas('usuario', fn ($u) => $u->where('rol_id', $filtros['rol_id']));
        }
        match ($filtros['cuenta'] ?? null) {
            'con' => $consulta->has('usuario'),
            'sin' => $consulta->doesntHave('usuario'),
            default => null,
        };

        return $consulta
            ->orderBy(Persona::withTrashed()->select('primer_apellido')->whereColumn('personas.id', 'empleados.persona_id'))
            ->orderBy(Persona::withTrashed()->select('primer_nombre')->whereColumn('personas.id', 'empleados.persona_id'))
            ->orderBy('empleados.id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }
}
