<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reporte\ReporteRequest;
use App\Queries\ReporteQuery;
use Illuminate\Http\JsonResponse;

/**
 * API de reportes (JSON, protegida con auth:sanctum). Solo administrador.
 */
class ReporteController extends Controller
{
    /** GET /api/reportes?desde=AAAA-MM-DD&hasta=AAAA-MM-DD — sin fechas, el mes en curso. */
    public function __invoke(ReporteRequest $request, ReporteQuery $consulta): JsonResponse
    {
        return response()->json(['data' => $consulta->generar(...$request->rango())]);
    }
}
