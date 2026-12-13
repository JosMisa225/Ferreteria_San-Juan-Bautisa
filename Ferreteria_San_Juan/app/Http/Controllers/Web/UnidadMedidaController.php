<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UnidadMedida\IndexUnidadMedidaRequest;
use App\Http\Requests\UnidadMedida\StoreUnidadMedidaRequest;
use App\Http\Requests\UnidadMedida\UpdateUnidadMedidaRequest;
use App\Models\UnidadMedida;
use App\Queries\UnidadMedidaQuery;
use App\Services\UnidadMedidaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de unidades de medida. Misma consulta y servicio que la API.
 */
class UnidadMedidaController extends Controller
{
    public function __construct(
        private UnidadMedidaQuery $consulta,
        private UnidadMedidaService $servicio,
    ) {}

    public function index(IndexUnidadMedidaRequest $request): View
    {
        $filtros = $request->filtros();
        $unidades = $this->consulta->paginar($filtros);

        return view($request->ajax() ? 'unidades._tabla' : 'unidades.index', compact('unidades', 'filtros'));
    }

    public function create(): View
    {
        return view('unidades.create', ['unidad' => new UnidadMedida]);
    }

    public function store(StoreUnidadMedidaRequest $request): RedirectResponse
    {
        $unidad = $this->servicio->crear($request->validated());

        return redirect()->route('unidades.show', $unidad->id)->with('status', 'Unidad de medida registrada correctamente.');
    }

    public function show(int $unidad): View
    {
        $unidad = UnidadMedida::withCount('productos')->findOrFail($unidad);

        return view('unidades.show', [
            'unidad' => $unidad,
            'productos' => $unidad->productos()->orderBy('nombre')->limit(50)->get(['id', 'codigo', 'nombre', 'existencia']),
        ]);
    }

    public function edit(int $unidad): View
    {
        return view('unidades.edit', ['unidad' => UnidadMedida::findOrFail($unidad)]);
    }

    public function update(UpdateUnidadMedidaRequest $request, int $unidad): RedirectResponse
    {
        $this->servicio->actualizar($unidad, $request->validated());

        return redirect()->route('unidades.show', $unidad)->with('status', 'Unidad de medida actualizada correctamente.');
    }

    public function destroy(int $unidad): RedirectResponse
    {
        $this->servicio->eliminar($unidad);

        return redirect()->route('unidades.index')->with('status', 'Unidad de medida enviada a la papelera.');
    }

    public function restore(int $unidad): RedirectResponse
    {
        $this->servicio->restaurar($unidad);

        return redirect()->route('unidades.show', $unidad)->with('status', 'Unidad de medida restaurada correctamente.');
    }
}
