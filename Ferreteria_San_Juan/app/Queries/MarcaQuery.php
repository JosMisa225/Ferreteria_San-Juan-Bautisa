<?php

namespace App\Queries;

use App\Models\Marca;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de marcas (SSR y API).
 */
class MarcaQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array{q?:string,proveedor_id?:int,ver?:string,per_page?:int}  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Marca::query()
            ->withCount('productos')
            ->with(['proveedores.empresa']);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        if (! empty($filtros['proveedor_id'])) {
            $consulta->whereHas('proveedores', fn ($p) => $p->where('proveedores.id', $filtros['proveedor_id']));
        }

        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $consulta->where('nombre', 'like', '%'.$palabra.'%');
        }

        return $consulta->orderBy('nombre')->orderBy('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }
}
