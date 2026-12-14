<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Categoria\IndexCategoriaRequest;
use App\Http\Requests\Categoria\StoreCategoriaRequest;
use App\Http\Requests\Categoria\UpdateCategoriaRequest;
use App\Models\Categoria;
use App\Models\Proveedor;
use App\Queries\CategoriaQuery;
use App\Services\CategoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de categorías de productos. Misma consulta y servicio que la API.
 */
class CategoriaController extends Controller
{
    public function __construct(
        private CategoriaQuery $consulta,
        private CategoriaService $servicio,
    ) {}

    public function index(IndexCategoriaRequest $request): View
    {
        $filtros = $request->filtros();
        $categorias = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('categorias._tabla', compact('categorias', 'filtros'));
        }

        return view('categorias.index', compact('categorias', 'filtros') + [
            'proveedores' => Proveedor::with('empresa')->get()->sortBy('empresa.razon_social'),
        ]);
    }

    public function create(): View
    {
        return view('categorias.create', ['categoria' => new Categoria]);
    }

    public function store(StoreCategoriaRequest $request): RedirectResponse|JsonResponse
    {
        $categoria = $this->servicio->crear($request->validated());
        // Desde el diálogo del formulario de producto: se agrega a la lista y queda elegida.
        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $categoria->id, 'texto' => $categoria->nombre]], 201);
        }

        return redirect()->route('categorias.show', $categoria->id)->with('status', 'Categoría registrada correctamente.');
    }

    public function show(int $categoria): View
    {
        $categoria = Categoria::with(CategoriaService::RELACIONES)->withCount('productos')->findOrFail($categoria);

        return view('categorias.show', [
            'categoria' => $categoria,
            'productos' => $categoria->productos()->with('marca')->orderBy('nombre')->limit(50)->get(),
        ]);
    }

    public function edit(int $categoria): View
    {
        $categoria = Categoria::findOrFail($categoria);

        return view('categorias.edit', ['categoria' => $categoria, 'prefijoFijo' => app(CategoriaService::class)->tieneCodigos($categoria)]);
    }

    public function update(UpdateCategoriaRequest $request, int $categoria): RedirectResponse
    {
        $this->servicio->actualizar($categoria, $request->validated());

        return redirect()->route('categorias.show', $categoria)->with('status', 'Categoría actualizada correctamente.');
    }

    public function destroy(int $categoria): RedirectResponse
    {
        $this->servicio->eliminar($categoria);

        return redirect()->route('categorias.index')->with('status', 'Categoría enviada a la papelera.');
    }

    public function restore(int $categoria): RedirectResponse
    {
        $this->servicio->restaurar($categoria);

        return redirect()->route('categorias.show', $categoria)->with('status', 'Categoría restaurada correctamente.');
    }
}
