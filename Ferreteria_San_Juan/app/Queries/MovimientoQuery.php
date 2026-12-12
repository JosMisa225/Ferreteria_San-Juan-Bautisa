<?php

namespace App\Queries;

use App\Models\MovimientoInventario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Consulta compartida del kardex (SSR y API): movimientos del más reciente
 * al más antiguo.
 *
 * Con un producto filtrado se calcula el saldo después de cada movimiento: existencia actual menos lo que
 * movieron los posteriores. Lo hace la base de datos, solo para la página pedida.
 */
class MovimientoQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = MovimientoInventario::query()
            ->select('movimientos_inventario.*')
            ->with(['producto.unidadMedida', 'tipo', 'empleado.persona']);

        $papelera = ($filtros['ver'] ?? 'activos') === 'eliminados';
        if ($papelera) {
            $consulta->onlyTrashed();
        }

        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(fn ($q) => $q->where('observacion', 'like', $texto)
                ->orWhereHas('producto', fn ($p) => $p->where('nombre', 'like', $texto)->orWhere('codigo', 'like', $texto)));
        }

        foreach (['producto_id', 'tipo_movimiento_id'] as $campo) {
            if (! empty($filtros[$campo])) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }
        match ($filtros['origen'] ?? null) {
            'compra' => $consulta->whereNotNull('compra_id'),
            'venta' => $consulta->whereNotNull('venta_id'),
            'pedido' => $consulta->whereNotNull('pedido_id'),
            'ajuste' => $consulta->whereNull('compra_id')->whereNull('venta_id')->whereNull('pedido_id'),
            default => null,
        };
        if (! empty($filtros['fecha_desde'])) {
            $consulta->whereDate('fecha', '>=', $filtros['fecha_desde']);
        }
        if (! empty($filtros['fecha_hasta'])) {
            $consulta->whereDate('fecha', '<=', $filtros['fecha_hasta']);
        }

        if ($this->conSaldo($filtros)) {
            $consulta->addSelect(['saldo' => DB::table('productos')
                ->selectRaw('productos.existencia - COALESCE((
                    SELECT SUM(CASE WHEN t.naturaleza = ? THEN p.cantidad ELSE -p.cantidad END)
                    FROM movimientos_inventario p
                    JOIN tipos_movimiento t ON t.id = p.tipo_movimiento_id
                    WHERE p.producto_id = movimientos_inventario.producto_id
                      AND p.deleted_at IS NULL
                      AND (p.fecha > movimientos_inventario.fecha
                           OR (p.fecha = movimientos_inventario.fecha AND p.id > movimientos_inventario.id))
                ), 0)', ['entrada'])
                ->whereColumn('productos.id', 'movimientos_inventario.producto_id')]);
        }

        return $consulta
            ->orderByDesc('fecha')
            ->orderByDesc('movimientos_inventario.id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }

    /**
     * El saldo depende solo del producto, no de los demás filtros: siempre es
     * la existencia que quedó tras ese movimiento. En la papelera no aplica.
     */
    public function conSaldo(array $filtros): bool
    {
        return ! empty($filtros['producto_id']) && ($filtros['ver'] ?? 'activos') !== 'eliminados';
    }
}
