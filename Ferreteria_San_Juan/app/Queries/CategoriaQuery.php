<?php

namespace App\Queries;

use App\Models\Categoria;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de categorías (SSR y API).
 */
class CategoriaQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array{q?:string,proveedor_id?:int,ver?:string,per_page?:int}  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Categoria::query()
            ->withCount('productos')
            ->with(['proveedores.empresa']);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        if (! empty($filtros['proveedor_id'])) {
            $consulta->whereHas('proveedores', fn ($p) => $p->where('proveedores.id', $filtros['proveedor_id']));
        }

        // Busca en el nombre y en el prefijo del código (HE, FO…).
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.addcslashes($palabra, '%_\\').'%';
            $consulta->where(fn ($c) => $c->where('nombre', 'like', $texto)->orWhere('prefijo', 'like', $texto));
        }

        return $consulta->orderBy('nombre')->orderBy('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }
}
