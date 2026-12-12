<?php

namespace App\Queries;

use App\Models\Cai;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de CAI (SSR y API).
 */
class CaiQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array{q?:string,situacion?:string,ver?:string,per_page?:int}  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Cai::query()->conUso();

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Cada palabra en el código CAI o en "establecimiento-punto-tipo" (ej. 000-001-01).
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(function ($q) use ($palabra, $texto) {
                $q->where('codigo', 'like', $texto);
                if (preg_match('/^(\d{3})-(\d{3})(?:-(\d{2}))?$/', $palabra, $m)) {
                    $q->orWhere(function ($p) use ($m) {
                        $p->where('establecimiento', $m[1])->where('punto_emision', $m[2]);
                        if (isset($m[3])) {
                            $p->where('tipo_documento', $m[3]);
                        }
                    });
                }
            });
        }

        $hoy = now()->toDateString();
        match ($filtros['situacion'] ?? null) {
            'activo' => $consulta->where('activo', true)->whereDate('fecha_limite_emision', '>=', $hoy),
            'inactivo' => $consulta->where('activo', false)->whereDate('fecha_limite_emision', '>=', $hoy),
            'vencido' => $consulta->whereDate('fecha_limite_emision', '<', $hoy),
            default => null,
        };

        return $consulta
            ->orderByDesc('activo')
            ->orderByDesc('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }
}
