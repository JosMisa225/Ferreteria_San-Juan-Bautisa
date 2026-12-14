<?php

namespace App\Queries;

use App\Models\Cliente;
use App\Models\EstadoPedido;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Ruta;
use App\Models\TipoEntrega;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Consulta compartida del listado de pedidos (SSR y API) y de los
 * catálogos de su formulario.
 */
class PedidoQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Pedido::query()->with([
            'cliente.persona', 'cliente.empresa', 'tipoEntrega', 'estado', 'direccion',
            'ruta.vehiculo', 'metodoPago', 'venta', 'detalles.producto',
        ]);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Cada palabra debe aparecer en el código, el cliente, la dirección o la ruta.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(fn ($q) => $q->where('codigo', 'like', $texto)
                ->orWhereHas('direccion', fn ($d) => $d->withTrashed()
                    ->where(fn ($d) => $d->where('direccion', 'like', $texto)->orWhere('ciudad', 'like', $texto)))
                ->orWhereHas('ruta', fn ($r) => $r->withTrashed()->where('codigo', 'like', $texto))
                ->orWhereHas('cliente', fn ($c) => $c->withTrashed()->where(fn ($c) => $c
                    ->whereHas('persona', fn ($p) => $p->where(fn ($p) => $p->where('primer_nombre', 'like', $texto)->orWhere('segundo_nombre', 'like', $texto)
                        ->orWhere('primer_apellido', 'like', $texto)->orWhere('segundo_apellido', 'like', $texto)
                        ->orWhere('dni', 'like', $texto)))
                    ->orWhereHas('empresa', fn ($e) => $e->where(fn ($e) => $e->where('razon_social', 'like', $texto)
                        ->orWhere('rtn', 'like', $texto))))));
        }

        foreach (['estado_pedido_id', 'tipo_entrega_id', 'venta_id'] as $campo) {
            if (! empty($filtros[$campo])) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }
        // Pedidos que viajan o viajaron en esa ruta.
        if (! empty($filtros['ruta_id'])) {
            $consulta->whereHas('entregas', fn ($e) => $e->where('ruta_id', $filtros['ruta_id']));
        }
        // Origen: entrega de una venta de la tienda o encargo que se paga al recibir.
        if (! empty($filtros['origen'])) {
            $consulta->where('desde_venta', $filtros['origen'] === 'venta');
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

    public function estados(): Collection
    {
        return EstadoPedido::orderBy('id')->get();
    }

    public function tiposEntrega(): Collection
    {
        return TipoEntrega::orderBy('id')->get();
    }

    public function metodosPago(): Collection
    {
        return MetodoPago::orderBy('id')->get();
    }

    /** Rutas a las que todavía se les puede asignar un pedido. */
    public function rutasProgramadas(): Collection
    {
        return Ruta::with(['vehiculo.modelo.marca', 'pedidos.direccion'])
            ->whereHas('estado', fn ($e) => $e->where('nombre', Ruta::PROGRAMADA))
            ->orderBy('fecha')->orderBy('id')->get();
    }
}
