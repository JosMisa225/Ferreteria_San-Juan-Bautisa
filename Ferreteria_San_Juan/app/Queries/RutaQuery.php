<?php

namespace App\Queries;

use App\Models\Empleado;
use App\Models\EstadoRuta;
use App\Models\RolRuta;
use App\Models\Ruta;
use App\Models\Vehiculo;
use App\Services\RutaService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Consulta compartida del listado de rutas (SSR y API).
 */
class RutaQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Ruta::query()->with(RutaService::RELACIONES);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Cada palabra debe coincidir con el código, la observación, la placa o alguien del personal.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(fn ($q) => $q->where('codigo', 'like', $texto)
                ->orWhere('observacion', 'like', $texto)
                ->orWhereHas('vehiculo', fn ($v) => $v->withTrashed()->where('placa', 'like', $texto))
                ->orWhereHas('personal.empleado.persona', fn ($p) => $p->withTrashed()
                    ->where(fn ($p) => $p->where('nombre', 'like', $texto)->orWhere('apellido', 'like', $texto))));
        }

        foreach (['estado_ruta_id', 'vehiculo_id'] as $campo) {
            if (! empty($filtros[$campo])) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }
        if (! empty($filtros['fecha_desde'])) {
            $consulta->whereDate('fecha', '>=', $filtros['fecha_desde']);
        }
        if (! empty($filtros['fecha_hasta'])) {
            $consulta->whereDate('fecha', '<=', $filtros['fecha_hasta']);
        }

        return $consulta
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }

    public function estados(): Collection
    {
        return EstadoRuta::orderBy('id')->get();
    }

    /** Vehículos con alguna ruta (también en la papelera), para el filtro. */
    public function vehiculosConRutas(): Collection
    {
        return Vehiculo::withTrashed()->with('modelo.marca')
            ->whereHas('rutas', fn ($r) => $r->withTrashed())->orderBy('placa')->get();
    }

    /** Vehículos activos, para el formulario. */
    public function vehiculos(): Collection
    {
        return Vehiculo::with('modelo.marca')->orderBy('placa')->get();
    }

    /** Empleados activos, para el formulario. */
    public function empleados(): Collection
    {
        return Empleado::with(['persona', 'cargo'])->get()
            ->sortBy(fn ($e) => "{$e->persona?->nombre} {$e->persona?->apellido}")->values();
    }

    public function roles(): Collection
    {
        return RolRuta::orderBy('id')->get();
    }
}
