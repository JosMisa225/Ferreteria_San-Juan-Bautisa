<?php

namespace App\Queries;

use App\Models\Cotizacion;
use App\Models\DetalleCotizacion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de cotizaciones (SSR y API).
 */
class CotizacionQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array{q?:string,estado_cotizacion_id?:int,fecha_desde?:string,fecha_hasta?:string,ver?:string,per_page?:int}  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        Cotizacion::vencerAtrasadas(); // el listado y el filtro por estado ya muestran las vencidas
        $consulta = Cotizacion::query()
            ->with(['cliente.persona', 'cliente.empresa', 'estado'])
            ->select('cotizaciones.*')
            // Total calculado en la BD (solo líneas activas), sin traer los detalles.
            ->selectSub(
                DetalleCotizacion::selectRaw('COALESCE(SUM(cantidad * precio_unitario), 0)')
                    ->whereColumn('cotizacion_id', 'cotizaciones.id'),
                'total'
            );

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Cada palabra debe aparecer en el código o en los datos del cliente.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(function ($q) use ($texto) {
                $q->where('codigo', 'like', $texto)
                    ->orWhereHas('cliente', function ($c) use ($texto) {
                        $c->whereHas('persona', fn ($p) => $p->where('primer_nombre', 'like', $texto)->orWhere('segundo_nombre', 'like', $texto)
                            ->orWhere('primer_apellido', 'like', $texto)->orWhere('segundo_apellido', 'like', $texto)
                            ->orWhere('dni', 'like', $texto))
                            ->orWhereHas('empresa', fn ($e) => $e->where('razon_social', 'like', $texto)
                                ->orWhere('rtn', 'like', $texto));
                    });
            });
        }

        if (! empty($filtros['estado_cotizacion_id'])) {
            $consulta->where('estado_cotizacion_id', $filtros['estado_cotizacion_id']);
        }
        if (! empty($filtros['fecha_desde'])) {
            $consulta->whereDate('fecha', '>=', $filtros['fecha_desde']);
        }
        if (! empty($filtros['fecha_hasta'])) {
            $consulta->whereDate('fecha', '<=', $filtros['fecha_hasta']);
        }

        return $consulta
            ->orderByDesc('id') // las más recientes primero, orden estable
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }
}
