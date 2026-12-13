<?php

namespace App\Queries;

use App\Models\Cliente;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de clientes (SSR y API).
 */
class ClienteQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array{q?:string,tipo?:string,ver?:string,per_page?:int}  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Cliente::query()->with(['persona.telefonos', 'empresa.telefonos'])->withCount('direcciones');

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        if (($filtros['tipo'] ?? null) === Cliente::NATURAL) {
            $consulta->whereNotNull('persona_id');
        } elseif (($filtros['tipo'] ?? null) === Cliente::JURIDICO) {
            $consulta->whereNotNull('empresa_id');
        }

        // Cada palabra debe aparecer en algún campo: "ana lopez" encuentra
        // primer nombre = Ana y primer apellido = López. Los OR van agrupados por palabra.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(function ($q) use ($texto) {
                $q->whereHas('persona', function ($p) use ($texto) {
                    $p->where('primer_nombre', 'like', $texto)->orWhere('segundo_nombre', 'like', $texto)
                        ->orWhere('primer_apellido', 'like', $texto)->orWhere('segundo_apellido', 'like', $texto)
                        ->orWhere('dni', 'like', $texto)
                        ->orWhere('rtn', 'like', $texto)
                        ->orWhere('correo', 'like', $texto)
                        ->orWhereHas('telefonos', fn ($t) => $t->where('numero', 'like', $texto));
                })->orWhereHas('empresa', function ($e) use ($texto) {
                    $e->where('razon_social', 'like', $texto)
                        ->orWhere('rtn', 'like', $texto)
                        ->orWhere('correo', 'like', $texto)
                        ->orWhereHas('telefonos', fn ($t) => $t->where('numero', 'like', $texto));
                });
            });
        }

        return $consulta
            ->orderBy('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }

    /**
     * Cifras del encabezado del listado (clientes activos, sin la papelera).
     *
     * @return array{registrados:int, naturales:int, juridicos:int, nuevos_mes:int}
     */
    public function indicadores(): array
    {
        $fila = Cliente::query()->toBase()
            ->selectRaw('COUNT(*) AS registrados')
            ->selectRaw('SUM(CASE WHEN persona_id IS NOT NULL THEN 1 ELSE 0 END) AS naturales')
            ->selectRaw('SUM(CASE WHEN empresa_id IS NOT NULL THEN 1 ELSE 0 END) AS juridicos')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS nuevos_mes', [now()->startOfMonth()])
            ->first();

        return [
            'registrados' => (int) $fila->registrados,
            'naturales' => (int) $fila->naturales,
            'juridicos' => (int) $fila->juridicos,
            'nuevos_mes' => (int) $fila->nuevos_mes,
        ];
    }
}
