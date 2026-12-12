<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Queries\PanelQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Panel de inicio (SSR). Misma consulta que la API.
 */
class PanelController extends Controller
{
    public function __invoke(Request $request, PanelQuery $consulta): View
    {
        return view('dashboard', $consulta->resumen($request->user()));
    }
}
