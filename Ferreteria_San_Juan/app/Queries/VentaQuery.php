<?php

namespace App\Queries;

use App\Models\Venta;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de ventas (SSR y API).
 */
class VentaQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Venta::query()
            ->with(['cliente.persona', 'cliente.empresa', 'estado', 'metodoPago', 'factura.cai', 'cotizacion']);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Cada palabra debe coincidir con el número de factura, el n.º de venta,
        // el código de la cotización o los datos del cliente.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(function ($q) use ($palabra, $texto) {
                // "000-001-01-00000025", "00000025" o "25" buscan el correlativo 25.
                if (preg_match('/^(?:\d{3}-\d{3}-\d{2}-)?(\d{1,8})$/', $palabra, $m)) {
                    $q->orWhere('ventas.id', (int) $m[1])
                        ->orWhereHas('factura', fn ($f) => $f->where('correlativo', (int) $m[1]));
                }
                $q->orWhereHas('cotizacion', fn ($c) => $c->where('codigo', 'like', $texto))
                    ->orWhereHas('cliente', function ($c) use ($texto) {
                        $c->whereHas('persona', fn ($p) => $p->where('primer_nombre', 'like', $texto)->orWhere('segundo_nombre', 'like', $texto)
                            ->orWhere('primer_apellido', 'like', $texto)->orWhere('segundo_apellido', 'like', $texto)
                            ->orWhere('dni', 'like', $texto))
                            ->orWhereHas('empresa', fn ($e) => $e->where('razon_social', 'like', $texto)
                                ->orWhere('rtn', 'like', $texto));
                    });
            });
        }

        foreach (['estado_venta_id', 'metodo_pago_id'] as $campo) {
            if (! empty($filtros[$campo])) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }
        if (! empty($filtros['fecha_desde'])) {
            $consulta->whereDate('fecha', '>=', $filtros['fecha_desde']);
        }
        if (! empty($filtros['fecha_hasta'])) {
            $consulta->whereDate('fecha', '<=', $filtros['fecha_hasta']);
        }

        return $consulta
            ->orderByDesc('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }

    /**
     * Cifras del encabezado del listado: lo vendido hoy y en el mes (solo
     * ventas pagadas, ISV incluido) y las anuladas del mes.
     *
     * @return array{hoy: array{cantidad:int,total:float}, mes: array{cantidad:int,total:float}, anuladas_mes: array{cantidad:int,total:float}}
     */
    public function indicadores(): array
    {
        $resumen = function (string $estado, $desde) {
            $fila = Venta::query()->whereHas('estado', fn ($e) => $e->where('nombre', $estado))
                ->where('fecha', '>=', $desde)->toBase()
                ->selectRaw('COUNT(*) AS cantidad, COALESCE(SUM(total), 0) AS total')->first();

            return ['cantidad' => (int) $fila->cantidad, 'total' => (float) $fila->total];
        };

        return [
            'hoy' => $resumen(Venta::PAGADA, today()),
            'mes' => $resumen(Venta::PAGADA, today()->startOfMonth()),
            'anuladas_mes' => $resumen(Venta::ANULADA, today()->startOfMonth()),
        ];
    }
}
