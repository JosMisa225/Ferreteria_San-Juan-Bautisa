<?php

namespace App\Queries;

use App\Models\Compra;
use App\Models\DetalleCompra;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de compras (SSR y API).
 */
class CompraQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Compra::query()
            ->select('compras.*')
            // Total calculado en la base (suma de cantidad × costo de las líneas activas).
            ->addSelect(['total_calculado' => DetalleCompra::selectRaw('COALESCE(SUM(cantidad * costo_unitario), 0)')
                ->whereColumn('compra_id', 'compras.id')])
            ->with(['proveedor.empresa', 'empleado.persona'])
            ->withCount('detalles');

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Cada palabra debe coincidir con el n.º de compra, la factura del
        // proveedor, el proveedor (razón social o RTN) o un producto comprado.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(function ($q) use ($palabra, $texto) {
                if (ctype_digit($palabra)) {
                    $q->orWhere('compras.id', (int) $palabra);
                }
                $q->orWhere('numero_factura_proveedor', 'like', $texto)
                    ->orWhereHas('proveedor.empresa', fn ($e) => $e->where('razon_social', 'like', $texto)
                        ->orWhere('rtn', 'like', $texto))
                    ->orWhereHas('detalles.producto', fn ($p) => $p->where('nombre', 'like', $texto)
                        ->orWhere('codigo', 'like', $texto));
            });
        }

        if (! empty($filtros['proveedor_id'])) {
            $consulta->where('proveedor_id', $filtros['proveedor_id']);
        }
        if (! empty($filtros['fecha_desde'])) {
            $consulta->whereDate('fecha', '>=', $filtros['fecha_desde']);
        }
        if (! empty($filtros['fecha_hasta'])) {
            $consulta->whereDate('fecha', '<=', $filtros['fecha_hasta']);
        }

        return $consulta
            ->orderByDesc('fecha')
            ->orderByDesc('compras.id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }
}
