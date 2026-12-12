<?php

namespace App\Queries;

use App\Models\MarcaVehiculo;
use App\Models\ModeloVehiculo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use App\Services\VehiculoService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Consulta compartida del listado de vehículos (SSR y API).
 */
class VehiculoQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Vehiculo::query()->with(VehiculoService::RELACIONES);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Cada palabra debe coincidir con la placa, el color, el modelo o la marca.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $sinGuion = str_replace('-', '', $palabra); // las placas se guardan sin guion
            $consulta->where(fn ($q) => $q->where('color', 'like', $texto)
                ->when($sinGuion !== '', fn ($q) => $q->orWhere('placa', 'like', '%'.$sinGuion.'%'))
                ->orWhereHas('modelo', fn ($m) => $m->withTrashed()
                    ->where(fn ($m) => $m->where('nombre', 'like', $texto)
                        ->orWhereHas('marca', fn ($c) => $c->withTrashed()->where('nombre', 'like', $texto)))));
        }

        if (! empty($filtros['tipo_vehiculo_id'])) {
            $consulta->where('tipo_vehiculo_id', $filtros['tipo_vehiculo_id']);
        }
        if (! empty($filtros['marca_vehiculo_id'])) {
            $consulta->whereHas('modelo', fn ($m) => $m->withTrashed()->where('marca_vehiculo_id', $filtros['marca_vehiculo_id']));
        }

        return $consulta
            ->orderBy('placa')
            ->orderBy('vehiculos.id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }

    /** Tipos activos, para el filtro y el formulario. */
    public function tipos(): Collection
    {
        return TipoVehiculo::orderBy('id')->get();
    }

    /** Marcas con algún vehículo (también en la papelera), para el filtro y las sugerencias. */
    public function marcas(): Collection
    {
        return MarcaVehiculo::whereHas('modelos.vehiculos', fn ($v) => $v->withTrashed())->orderBy('nombre')->get();
    }

    /** Modelos con algún vehículo, para las sugerencias del formulario. */
    public function modelos(): Collection
    {
        return ModeloVehiculo::with('marca')->whereHas('vehiculos', fn ($v) => $v->withTrashed())->orderBy('nombre')->get();
    }
}
