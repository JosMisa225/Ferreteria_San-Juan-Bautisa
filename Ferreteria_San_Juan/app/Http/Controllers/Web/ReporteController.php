<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reporte\ReporteRequest;
use App\Queries\ReporteQuery;
use Illuminate\View\View;

/**
 * Pantalla de reportes (SSR). Misma consulta que la API; se imprime desde el navegador.
 */
class ReporteController extends Controller
{
    public function __invoke(ReporteRequest $request, ReporteQuery $consulta): View
    {
        return view('reportes.index', ['reporte' => $consulta->generar(...$request->rango())]);
    }
}
