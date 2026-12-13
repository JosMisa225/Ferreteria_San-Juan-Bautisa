<?php

namespace App\Queries;

use App\Models\Empresa;
use App\Models\Proveedor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de proveedores (SSR y API).
 */
class ProveedorQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array{q?:string,categoria_id?:int,ver?:string,per_page?:int}  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Proveedor::query()
            ->with(['empresa.telefonos', 'empresa.cliente', 'categorias']);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Solo los que surten esa categoría.
        if (! empty($filtros['categoria_id'])) {
            $consulta->whereHas('categorias', fn ($c) => $c->where('categorias.id', $filtros['categoria_id']));
        }

        // Cada palabra en razón social, RTN, correo, teléfonos o persona de contacto.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(fn ($p) => $p->where('contacto', 'like', $texto)
                ->orWhereHas('empresa', fn ($e) => $e->where(fn ($q) => $q->where('razon_social', 'like', $texto)
                    ->orWhere('rtn', 'like', $texto)
                    ->orWhere('correo', 'like', $texto)
                    ->orWhereHas('telefonos', fn ($t) => $t->where('numero', 'like', $texto)))));
        }

        return $consulta
            // Orden alfabético por razón social (subconsulta a empresas).
            ->orderBy(Empresa::select('razon_social')->whereColumn('empresas.id', 'proveedores.empresa_id'))
            ->orderBy('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }
}
