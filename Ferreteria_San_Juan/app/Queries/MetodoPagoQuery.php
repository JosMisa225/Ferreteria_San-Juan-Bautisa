<?php

namespace App\Queries;

use App\Models\MetodoPago;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de métodos de pago (SSR y API).
 */
class MetodoPagoQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array{q?:string,ver?:string,per_page?:int}  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = MetodoPago::query()->withCount(['ventas', 'pedidos']);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $consulta->where('nombre', 'like', '%'.addcslashes($palabra, '%_\\').'%');
        }

        // Mismo orden en que aparecen al cobrar.
        return $consulta->orderBy('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }
}
