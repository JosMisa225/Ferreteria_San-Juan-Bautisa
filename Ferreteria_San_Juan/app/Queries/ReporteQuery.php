<?php

namespace App\Queries;

use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Venta;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Reportes del administrador para un rango de fechas (SSR y API).
 *
 * - Ventas: solo las pagadas; las anuladas se cuentan aparte. Los totales
 *   incluyen ISV y no incluyen envíos. Las ventas en la papelera no cuentan.
 * - Compras: costo de lo comprado (cantidad × costo unitario).
 * - Pedidos: por la fecha en que se registraron; entregas por la fecha del resultado.
 * - Existencia baja: el estado actual (no depende de las fechas).
 */
class ReporteQuery
{
    /** Filas de las listas «más vendidos» y «existencia baja». */
    public const LIMITE = 10;

    /** @return array<string, mixed> */
    public function generar(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $inicio = $desde->copy()->startOfDay();
        $fin = $hasta->copy()->endOfDay();

        $pagadas = $this->ventas($inicio, $fin, Venta::PAGADA);
        $anuladas = $this->ventas($inicio, $fin, Venta::ANULADA);
        $resumenVentas = (clone $pagadas)->selectRaw('COUNT(*) AS cantidad, COALESCE(SUM(ventas.total), 0) AS total')->first();
        $resumenAnuladas = (clone $anuladas)->selectRaw('COUNT(*) AS cantidad, COALESCE(SUM(ventas.total), 0) AS total')->first();
        $compras = $this->compras($inicio, $fin);
        $cantidad = (int) $resumenVentas->cantidad;
        $total = round((float) $resumenVentas->total, 2);

        return [
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'resumen' => [
                'ventas' => $cantidad,
                'vendido' => $total,
                'ticket_promedio' => $cantidad ? round($total / $cantidad, 2) : 0.0,
                'anuladas' => (int) $resumenAnuladas->cantidad,
                'anulado' => round((float) $resumenAnuladas->total, 2),
                'compras' => (int) (clone $compras)->distinct()->count('compras.id'),
                'comprado' => round((float) (clone $compras)->sum(DB::raw('detalle_compra.cantidad * detalle_compra.costo_unitario')), 2),
                'pedidos_entregados' => $this->pedidosEntregados($inicio, $fin),
            ],
            'ventas_por_dia' => (clone $pagadas)
                ->selectRaw('DATE(ventas.fecha) AS dia, COUNT(*) AS cantidad, SUM(ventas.total) AS total')
                ->groupBy(DB::raw('DATE(ventas.fecha)'))->orderBy('dia')->get()
                ->map(fn ($f) => ['dia' => (string) $f->dia, 'cantidad' => (int) $f->cantidad, 'total' => round((float) $f->total, 2)])->all(),
            'por_metodo' => (clone $pagadas)->join('metodos_pago', 'metodos_pago.id', '=', 'ventas.metodo_pago_id')
                ->selectRaw('metodos_pago.nombre AS nombre, COUNT(*) AS cantidad, SUM(ventas.total) AS total')
                ->groupBy('metodos_pago.id', 'metodos_pago.nombre')->orderByDesc('total')->get()
                ->map(fn ($f) => ['nombre' => $f->nombre, 'cantidad' => (int) $f->cantidad, 'total' => round((float) $f->total, 2)])->all(),
            'por_empleado' => $this->porEmpleado($pagadas),
            'mas_vendidos' => $this->masVendidos($pagadas),
            'por_proveedor' => (clone $compras)
                ->join('proveedores', 'proveedores.id', '=', 'compras.proveedor_id')
                ->join('empresas', 'empresas.id', '=', 'proveedores.empresa_id')
                ->selectRaw('empresas.razon_social AS proveedor, COUNT(DISTINCT compras.id) AS compras, SUM(detalle_compra.cantidad * detalle_compra.costo_unitario) AS total')
                ->groupBy('proveedores.id', 'empresas.razon_social')->orderByDesc('total')->get()
                ->map(fn ($f) => ['proveedor' => $f->proveedor, 'compras' => (int) $f->compras, 'total' => round((float) $f->total, 2)])->all(),
            'pedidos_por_estado' => DB::table('pedidos')->whereNull('pedidos.deleted_at')
                ->whereBetween('pedidos.fecha', [$inicio, $fin])
                ->join('estados_pedido', 'estados_pedido.id', '=', 'pedidos.estado_pedido_id')
                ->selectRaw('estados_pedido.nombre AS estado, COUNT(*) AS cantidad')
                ->groupBy('estados_pedido.id', 'estados_pedido.nombre')->orderBy('estados_pedido.id')->get()
                ->map(fn ($f) => ['estado' => $f->estado, 'cantidad' => (int) $f->cantidad])->all(),
            'entregas_por_empleado' => $this->entregasPorEmpleado($inicio, $fin),
            'existencia_baja' => $this->existenciaBaja(),
            'hay_datos' => $cantidad > 0 || (int) $resumenAnuladas->cantidad > 0 || (int) (clone $compras)->count() > 0,
            'registros' => $this->registros(),
        ];
    }

    /**
     * Primera y última fecha con ventas o compras registradas, para orientar
     * cuando el rango elegido no tiene movimientos.
     *
     * @return array{desde: ?string, hasta: ?string}
     */
    private function registros(): array
    {
        $fechas = collect([
            DB::table('ventas')->whereNull('deleted_at')->selectRaw('MIN(fecha) AS desde, MAX(fecha) AS hasta')->first(),
            DB::table('compras')->whereNull('deleted_at')->selectRaw('MIN(fecha) AS desde, MAX(fecha) AS hasta')->first(),
        ]);
        $desde = $fechas->pluck('desde')->filter()->min();
        $hasta = $fechas->pluck('hasta')->filter()->max();

        return [
            'desde' => $desde ? substr((string) $desde, 0, 10) : null,
            'hasta' => $hasta ? substr((string) $hasta, 0, 10) : null,
        ];
    }

    /** Ventas del rango en un estado (Pagada o Anulada), sin las de la papelera. */
    private function ventas(CarbonInterface $inicio, CarbonInterface $fin, string $estado): Builder
    {
        return DB::table('ventas')->whereNull('ventas.deleted_at')
            ->whereBetween('ventas.fecha', [$inicio, $fin])
            ->join('estados_venta', 'estados_venta.id', '=', 'ventas.estado_venta_id')
            ->where('estados_venta.nombre', $estado);
    }

    /** Líneas de las compras del rango (sin las de la papelera). */
    private function compras(CarbonInterface $inicio, CarbonInterface $fin): Builder
    {
        return DB::table('compras')->whereNull('compras.deleted_at')
            ->whereBetween('compras.fecha', [$inicio, $fin])
            ->join('detalle_compra', 'detalle_compra.compra_id', '=', 'compras.id')
            ->whereNull('detalle_compra.deleted_at');
    }

    private function pedidosEntregados(CarbonInterface $inicio, CarbonInterface $fin): int
    {
        return Pedido::whereHas('estado', fn ($e) => $e->where('nombre', Pedido::ENTREGADO))
            ->whereBetween('fecha_entrega', [$inicio, $fin])->count();
    }

    /** @return list<array{empleado:string, cantidad:int, total:float}> */
    private function porEmpleado(Builder $pagadas): array
    {
        $filas = (clone $pagadas)->selectRaw('ventas.empleado_id, COUNT(*) AS cantidad, SUM(ventas.total) AS total')
            ->groupBy('ventas.empleado_id')->orderByDesc('total')->get();
        $empleados = Empleado::withTrashed()->with('persona')->findMany($filas->pluck('empleado_id'))->keyBy('id');

        return $filas->map(fn ($f) => [
            'empleado' => $empleados[$f->empleado_id]?->persona?->nombreCompleto() ?? 'Empleado #'.$f->empleado_id,
            'cantidad' => (int) $f->cantidad,
            'total' => round((float) $f->total, 2),
        ])->all();
    }

    /** @return list<array{codigo:string, nombre:string, unidad:string, cantidad:float, total:float}> */
    private function masVendidos(Builder $pagadas): array
    {
        return (clone $pagadas)
            ->join('detalle_venta', 'detalle_venta.venta_id', '=', 'ventas.id')
            ->whereNull('detalle_venta.deleted_at')
            ->join('productos', 'productos.id', '=', 'detalle_venta.producto_id')
            ->join('unidades_medida', 'unidades_medida.id', '=', 'productos.unidad_medida_id')
            ->selectRaw('productos.id, productos.codigo, productos.nombre, unidades_medida.abreviatura AS unidad, SUM(detalle_venta.cantidad) AS cantidad, SUM(detalle_venta.cantidad * detalle_venta.precio_unitario) AS total')
            ->groupBy('productos.id', 'productos.codigo', 'productos.nombre', 'unidades_medida.abreviatura')
            ->orderByDesc('cantidad')->orderByDesc('total')->limit(self::LIMITE)->get()
            ->map(fn ($f) => [
                'id' => (int) $f->id, 'codigo' => $f->codigo, 'nombre' => $f->nombre, 'unidad' => $f->unidad,
                'cantidad' => round((float) $f->cantidad, 2), 'total' => round((float) $f->total, 2),
            ])->all();
    }

    /**
     * Resultado de las entregas de cada empleado que iba en la ruta.
     *
     * @return list<array{empleado:string, entregados:int, no_recibidos:int}>
     */
    private function entregasPorEmpleado(CarbonInterface $inicio, CarbonInterface $fin): array
    {
        $filas = DB::table('entregas_ruta')->whereNull('entregas_ruta.deleted_at')
            ->whereBetween('entregas_ruta.fecha_resultado', [$inicio, $fin])
            ->join('estados_pedido', 'estados_pedido.id', '=', 'entregas_ruta.estado_pedido_id')
            ->whereIn('estados_pedido.nombre', [Pedido::ENTREGADO, Pedido::NO_RECIBIDO])
            ->join('ruta_empleados', fn ($j) => $j->on('ruta_empleados.ruta_id', '=', 'entregas_ruta.ruta_id')->whereNull('ruta_empleados.deleted_at'))
            ->selectRaw('ruta_empleados.empleado_id, SUM(CASE WHEN estados_pedido.nombre = ? THEN 1 ELSE 0 END) AS entregados, SUM(CASE WHEN estados_pedido.nombre = ? THEN 1 ELSE 0 END) AS no_recibidos', [Pedido::ENTREGADO, Pedido::NO_RECIBIDO])
            ->groupBy('ruta_empleados.empleado_id')->orderByDesc('entregados')->get();
        $empleados = Empleado::withTrashed()->with('persona')->findMany($filas->pluck('empleado_id'))->keyBy('id');

        return $filas->map(fn ($f) => [
            'empleado' => $empleados[$f->empleado_id]?->persona?->nombreCompleto() ?? 'Empleado #'.$f->empleado_id,
            'entregados' => (int) $f->entregados,
            'no_recibidos' => (int) $f->no_recibidos,
        ])->all();
    }

    /** @return array{total:int, productos:list<array<string, mixed>>} */
    private function existenciaBaja(): array
    {
        $consulta = Producto::query()->whereColumn('existencia', '<=', 'existencia_minima')
            ->whereHas('estadoProducto', fn ($e) => $e->where('nombre', 'Activo'));

        return [
            'total' => (clone $consulta)->count(),
            'productos' => $consulta->with('unidadMedida')->orderByRaw('existencia - existencia_minima')->orderBy('nombre')
                ->limit(self::LIMITE)->get()
                ->map(fn (Producto $p) => [
                    'id' => $p->id, 'codigo' => $p->codigo, 'nombre' => $p->nombre, 'unidad' => $p->unidadMedida?->abreviatura,
                    'existencia' => (float) $p->existencia, 'minima' => (float) $p->existencia_minima,
                ])->all(),
        ];
    }
}
