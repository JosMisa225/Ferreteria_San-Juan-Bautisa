<?php

namespace App\Queries;

use App\Models\UnidadMedida;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de unidades de medida (SSR y API).
 */
class UnidadMedidaQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array{q?:string,ver?:string,per_page?:int}  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = UnidadMedida::query()->withCount('productos');

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Busca en el nombre y en la abreviatura.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.addcslashes($palabra, '%_\\').'%';
            $consulta->where(fn ($c) => $c->where('nombre', 'like', $texto)->orWhere('abreviatura', 'like', $texto));
        }

        return $consulta->orderBy('nombre')->orderBy('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }
}
