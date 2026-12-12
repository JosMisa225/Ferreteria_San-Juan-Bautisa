<?php

namespace App\Queries;

use App\Models\CanalPedido;
use App\Models\Cliente;
use App\Models\EstadoPedido;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Producto;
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
            'cliente.persona', 'cliente.empresa', 'canal', 'tipoEntrega', 'estado', 'direccion',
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
                    ->whereHas('persona', fn ($p) => $p->where(fn ($p) => $p->where('nombre', 'like', $texto)
                        ->orWhere('apellido', 'like', $texto)
                        ->orWhere('dni', 'like', $texto)))
                    ->orWhereHas('empresa', fn ($e) => $e->where(fn ($e) => $e->where('razon_social', 'like', $texto)
                        ->orWhere('rtn', 'like', $texto))))));
        }

        foreach (['estado_pedido_id', 'tipo_entrega_id', 'canal_pedido_id', 'ruta_id', 'venta_id'] as $campo) {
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

    public function estados(): Collection
    {
        return EstadoPedido::orderBy('id')->get();
    }

    public function tiposEntrega(): Collection
    {
        return TipoEntrega::orderBy('id')->get();
    }

    public function canales(): Collection
    {
        return CanalPedido::orderBy('id')->get();
    }

    public function metodosPago(): Collection
    {
        return MetodoPago::orderBy('id')->get();
    }

    /** Clientes activos con sus direcciones, para el formulario. */
    public function clientes(): Collection
    {
        return Cliente::with(['persona', 'empresa', 'direcciones'])->get()
            ->sortBy(fn ($c) => $c->nombreMostrar(), SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    public function productos(): Collection
    {
        return Producto::with('unidadMedida')->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'precio_venta', 'existencia', 'unidad_medida_id']);
    }

    /** Rutas a las que todavía se les puede asignar un pedido. */
    public function rutasProgramadas(): Collection
    {
        return Ruta::with('vehiculo.modelo.marca')
            ->whereHas('estado', fn ($e) => $e->where('nombre', Ruta::PROGRAMADA))
            ->orderBy('fecha')->orderBy('id')->get();
    }
}
