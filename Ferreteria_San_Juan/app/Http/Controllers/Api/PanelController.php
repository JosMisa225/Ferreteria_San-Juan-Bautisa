<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Queries\PanelQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/panel — resumen del día (auth:sanctum).
 */
class PanelController extends Controller
{
    public function __invoke(Request $request, PanelQuery $consulta): JsonResponse
    {
        $r = $consulta->resumen($request->user());
        $ventas = fn (?array $v) => $v === null ? null : ['cantidad' => $v['cantidad'], 'total' => number_format($v['total'], 2, '.', '')];

        return response()->json(['data' => [
            'ventas_hoy' => $ventas($r['ventas_hoy']),
            'ventas_mes' => $ventas($r['ventas_mes']),
            'pedidos_pendientes' => [
                'total' => $r['total_pedidos'],
                'primeros' => $r['pedidos']->map(fn ($p) => [
                    'id' => $p->id,
                    'codigo' => $p->codigo,
                    'cliente' => $p->cliente?->nombreMostrar(),
                    'estado' => $p->estado?->nombre,
                    'tipo_entrega' => $p->tipoEntrega?->nombre,
                    'fecha_entrega_estimada' => $p->fecha_entrega_estimada?->toIso8601String(),
                ]),
            ],
            'rutas_del_dia' => [
                'total' => $r['total_rutas'],
                'en_curso' => $r['total_rutas_en_curso'],
                'primeras' => $r['rutas']->map(fn ($ruta) => [
                    'id' => $ruta->id,
                    'codigo' => $ruta->codigo,
                    'fecha' => $ruta->fecha->toDateString(),
                    'estado' => $ruta->estado?->nombre,
                    'vehiculo' => $ruta->vehiculo?->descripcion(),
                    'conductor' => $ruta->conductor()?->nombreEmpleado(),
                    'pedidos' => $ruta->pedidos_count,
                    'pedidos_pendientes' => $ruta->pedidos_pendientes_count,
                ]),
            ],
            // null si el rol no ve productos (Repartidor).
            'productos_bajo_minimo' => $r['productos'] === null ? null : [
                'total' => $r['total_productos'],
                'primeros' => $r['productos']->map->only(['id', 'codigo', 'nombre', 'existencia', 'existencia_minima']),
            ],
            'aviso_cai' => $r['aviso_cai'],
        ]]);
    }
}
