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
     * @param  array{q?:string,es_cliente?:string,ver?:string,per_page?:int}  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Proveedor::query()
            ->with(['empresa.telefonos', 'empresa.cliente'])
            ->withCount('contactos');

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Cada palabra en razón social, RTN, correo, teléfonos o nombre de un contacto.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->whereHas('empresa', function ($e) use ($texto) {
                $e->where(fn ($q) => $q->where('razon_social', 'like', $texto)
                    ->orWhere('rtn', 'like', $texto)
                    ->orWhere('correo', 'like', $texto)
                    ->orWhereHas('telefonos', fn ($t) => $t->where('numero', 'like', $texto))
                    ->orWhereHas('contactos.persona', fn ($p) => $p->where('nombre', 'like', $texto)
                        ->orWhere('apellido', 'like', $texto)));
            });
        }

        if (($filtros['es_cliente'] ?? null) === 'si') {
            $consulta->whereHas('empresa.cliente');
        } elseif (($filtros['es_cliente'] ?? null) === 'no') {
            $consulta->whereDoesntHave('empresa.cliente');
        }

        return $consulta
            // Orden alfabético por razón social (subconsulta a empresas).
            ->orderBy(Empresa::select('razon_social')->whereColumn('empresas.id', 'proveedores.empresa_id'))
            ->orderBy('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }
}
