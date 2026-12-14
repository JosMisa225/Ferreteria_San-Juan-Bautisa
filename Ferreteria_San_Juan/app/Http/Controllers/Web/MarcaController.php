<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marca\IndexMarcaRequest;
use App\Http\Requests\Marca\StoreMarcaRequest;
use App\Http\Requests\Marca\UpdateMarcaRequest;
use App\Models\Marca;
use App\Models\Proveedor;
use App\Queries\BuscadorQuery;
use App\Queries\MarcaQuery;
use App\Services\MarcaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de marcas de productos. Misma consulta y servicio que la API.
 */
class MarcaController extends Controller
{
    public function __construct(
        private MarcaQuery $consulta,
        private MarcaService $servicio,
    ) {}

    public function index(IndexMarcaRequest $request): View
    {
        $filtros = $request->filtros();
        $marcas = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('marcas._tabla', compact('marcas', 'filtros'));
        }

        return view('marcas.index', compact('marcas', 'filtros') + [
            'proveedores' => Proveedor::with('empresa')->get()->sortBy('empresa.razon_social'),
        ]);
    }

    public function create(): View
    {
        return view('marcas.create', ['marca' => new Marca]);
    }

    public function store(StoreMarcaRequest $request): RedirectResponse|JsonResponse
    {
        $marca = $this->servicio->crear($request->validated());
        // Desde el diálogo del formulario de producto: se devuelve lista para elegirla en el buscador.
        if ($request->expectsJson()) {
            return response()->json(['data' => app(BuscadorQuery::class)->marcaPorId($marca->id)], 201);
        }

        return redirect()->route('marcas.show', $marca->id)->with('status', 'Marca registrada correctamente.');
    }

    public function show(int $marca): View
    {
        $marca = Marca::with(MarcaService::RELACIONES)->withCount('productos')->findOrFail($marca);

        return view('marcas.show', [
            'marca' => $marca,
            'productos' => $marca->productos()->with('categoria')->orderBy('nombre')->limit(50)->get(),
        ]);
    }

    public function edit(int $marca): View
    {
        return view('marcas.edit', ['marca' => Marca::findOrFail($marca)]);
    }

    public function update(UpdateMarcaRequest $request, int $marca): RedirectResponse
    {
        $this->servicio->actualizar($marca, $request->validated());

        return redirect()->route('marcas.show', $marca)->with('status', 'Marca actualizada correctamente.');
    }

    public function destroy(int $marca): RedirectResponse
    {
        $this->servicio->eliminar($marca);

        return redirect()->route('marcas.index')->with('status', 'Marca enviada a la papelera.');
    }

    public function restore(int $marca): RedirectResponse
    {
        $this->servicio->restaurar($marca);

        return redirect()->route('marcas.show', $marca)->with('status', 'Marca restaurada correctamente.');
    }
}
