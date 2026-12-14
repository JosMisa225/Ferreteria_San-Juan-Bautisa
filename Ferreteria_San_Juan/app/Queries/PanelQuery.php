<?php

namespace App\Queries;

use App\Models\Cai;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Ruta;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Builder;

/**
 * Resumen del día para el panel de inicio (SSR y API). Solo lectura:
 * cada lista trae los primeros registros y su total; el resto se ve en su módulo.
 */
class PanelQuery
{
    public const POR_LISTA = 5;

    /**
     * Las ventas y el aviso del CAI son null si el rol del usuario no puede ver ventas;
     * los productos con poca existencia, si no puede ver productos (Repartidor).
     *
     * @return array<string, mixed>
     */
    public function resumen(User $usuario): array
    {
        $veVentas = $usuario->puedeUsar('ventas.index');
        $veProductos = $usuario->puedeUsar('productos.index');
        $pedidos = Pedido::query()->abiertos();
        $rutas = $this->rutasDelDia();
        $productos = Producto::query()->whereColumn('existencia', '<=', 'existencia_minima');

        return [
            'ventas_hoy' => ! $veVentas ? null : $this->ventas(fn ($v) => $v->whereDate('fecha', today())),
            'ventas_mes' => ! $veVentas ? null : $this->ventas(fn ($v) => $v->where('fecha', '>=', today()->startOfMonth())
                ->where('fecha', '<', today()->addDay())),

            'total_pedidos' => (clone $pedidos)->count(),
            // Primero los que tienen fecha prometida, del más próximo al más lejano.
            'pedidos' => $pedidos->with(['cliente.persona', 'cliente.empresa', 'estado', 'tipoEntrega', 'ruta'])
                ->orderByRaw('fecha_entrega_estimada IS NULL')
                ->orderBy('fecha_entrega_estimada')->orderBy('id')
                ->limit(self::POR_LISTA)->get(),

            'total_rutas_en_curso' => Ruta::query()->enCurso()->count(),
            'total_rutas' => (clone $rutas)->count(),
            'rutas' => $rutas->with(['estado', 'vehiculo.modelo.marca', 'personal.empleado.persona', 'personal.rol'])
                ->withCount(['pedidos', 'pedidos as pedidos_pendientes_count' => fn ($p) => $p->abiertos()])
                ->orderBy('fecha')->orderBy('id')
                ->limit(self::POR_LISTA)->get(),

            'total_productos' => ! $veProductos ? null : (clone $productos)->count(),
            // Primero los agotados y los que están más por debajo de su mínimo.
            'productos' => ! $veProductos ? null : $productos->with('unidadMedida')
                ->orderByRaw('existencia - existencia_minima')->orderBy('nombre')
                ->limit(self::POR_LISTA)->get(),

            'aviso_cai' => ! $veVentas ? null : $this->avisoCai(),
        ];
    }

    /**
     * Las anuladas no cuentan. El total incluye ISV y no incluye envíos.
     *
     * @return array{cantidad: int, total: float}
     */
    private function ventas(\Closure $periodo): array
    {
        $ventas = Venta::whereHas('estado', fn ($e) => $e->where('nombre', Venta::PAGADA))->where($periodo);

        return ['cantidad' => (clone $ventas)->count(), 'total' => round((float) $ventas->sum('total'), 2)];
    }

    /** Las que están en la calle (o de regreso) y las programadas para hoy (o atrasadas, sin iniciar). */
    private function rutasDelDia(): Builder
    {
        return Ruta::query()->where(fn ($r) => $r
            ->whereHas('estado', fn ($e) => $e->whereIn('nombre', [Ruta::EN_CURSO, Ruta::DE_REGRESO]))
            ->orWhere(fn ($r) => $r->whereDate('fecha', '<=', today())
                ->whereHas('estado', fn ($e) => $e->where('nombre', Ruta::PROGRAMADA))));
    }

    private function avisoCai(): ?string
    {
        $cai = Cai::query()->vigenteParaFacturar()->conUso()->first();

        if (! $cai || $cai->disponibles() === 0) {
            return 'No hay un CAI vigente: las ventas se registran sin factura.';
        }

        return $cai->aviso() ? "CAI {$cai->codigo}: {$cai->aviso()}" : null;
    }
}
