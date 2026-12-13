<?php

namespace App\Queries;

use App\Models\DireccionCliente;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Consulta compartida del listado de direcciones (SSR y API).
 */
class DireccionQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = DireccionCliente::query()->with(['cliente.persona', 'cliente.empresa']);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Cada palabra debe coincidir con la dirección, la referencia, la ciudad o el cliente.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(fn ($q) => $q->where('direccion', 'like', $texto)
                ->orWhere('referencia', 'like', $texto)
                ->orWhere('ciudad', 'like', $texto)
                ->orWhereHas('cliente', fn ($c) => $c->withTrashed()
                    ->where(fn ($c) => $c->whereHas('persona', fn ($p) => $p->where('primer_nombre', 'like', $texto)->orWhere('segundo_nombre', 'like', $texto)
                        ->orWhere('primer_apellido', 'like', $texto)->orWhere('segundo_apellido', 'like', $texto)->orWhere('dni', 'like', $texto))
                        ->orWhereHas('empresa', fn ($e) => $e->where('razon_social', 'like', $texto)->orWhere('rtn', 'like', $texto)))));
        }

        if (! empty($filtros['cliente_id'])) {
            $consulta->where('cliente_id', $filtros['cliente_id']);
        }
        if (! empty($filtros['ciudad'])) {
            $consulta->where('ciudad', $filtros['ciudad']);
        }

        return $consulta
            ->orderBy('ciudad')
            ->orderBy('direcciones_cliente.id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }

    /** Ciudades ya registradas, para el filtro. */
    public function ciudades(): Collection
    {
        return DireccionCliente::query()->distinct()->orderBy('ciudad')->pluck('ciudad');
    }
}
