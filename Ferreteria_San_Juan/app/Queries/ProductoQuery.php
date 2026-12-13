<?php

namespace App\Queries;

use App\Models\Producto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de productos (SSR y API).
 */
class ProductoQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array{q?:string,categoria_id?:int,estado_producto_id?:int,stock?:string,ver?:string,per_page?:int}  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Producto::query()
            ->with(['categoria', 'marca', 'unidadMedida', 'estadoProducto']);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed(); // papelera
        }

        if (! empty($filtros['q'])) {
            $texto = '%'.$filtros['q'].'%';
            // Los OR van agrupados para no anular los demás filtros.
            $consulta->where(function ($q) use ($texto) {
                $q->where('codigo', 'like', $texto)
                    ->orWhere('nombre', 'like', $texto)
                    ->orWhere('modelo', 'like', $texto)
                    ->orWhereHas('marca', fn ($m) => $m->where('nombre', 'like', $texto));
            });
        }

        if (! empty($filtros['categoria_id'])) {
            $consulta->where('categoria_id', $filtros['categoria_id']);
        }

        if (! empty($filtros['estado_producto_id'])) {
            $consulta->where('estado_producto_id', $filtros['estado_producto_id']);
        }

        match ($filtros['stock'] ?? null) {
            'bajo' => $consulta->whereColumn('existencia', '<=', 'existencia_minima'),
            'agotado' => $consulta->where('existencia', '<=', 0),
            default => null,
        };

        return $consulta
            ->orderBy('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros); // conserva búsqueda y filtros en los enlaces
    }

    /**
     * Cifras del encabezado del listado, sobre los productos activos (sin la
     * papelera): con los mismos criterios que los filtros de existencia.
     *
     * @return array{registrados:int, bajo_minimo:int, agotados:int}
     */
    public function indicadores(): array
    {
        $fila = Producto::query()->toBase()
            ->selectRaw('COUNT(*) AS registrados')
            ->selectRaw('SUM(CASE WHEN existencia <= existencia_minima THEN 1 ELSE 0 END) AS bajo_minimo')
            ->selectRaw('SUM(CASE WHEN existencia <= 0 THEN 1 ELSE 0 END) AS agotados')
            ->first();

        return [
            'registrados' => (int) $fila->registrados,
            'bajo_minimo' => (int) $fila->bajo_minimo,
            'agotados' => (int) $fila->agotados,
        ];
    }
}
