<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Producto\IndexProductoRequest;
use App\Http\Requests\Producto\StoreProductoRequest;
use App\Http\Requests\Producto\UpdateProductoRequest;
use App\Models\Categoria;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\EstadoProducto;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Queries\ProductoQuery;
use App\Services\ProductoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de productos. Usa la misma consulta y servicio que la API.
 */
class ProductoController extends Controller
{
    public function __construct(
        private ProductoQuery $consulta,
        private ProductoService $servicio,
    ) {}

    public function index(IndexProductoRequest $request): View
    {
        $filtros = $request->filtros();
        $productos = $this->consulta->paginar($filtros);

        // Petición AJAX del listado dinámico: solo la parcial de la tabla.
        if ($request->ajax()) {
            return view('productos._tabla', compact('productos', 'filtros'));
        }

        return view('productos.index', array_merge(
            compact('productos', 'filtros'),
            ['indicadores' => $this->consulta->indicadores()],
            $this->catalogos(),
        ));
    }

    public function create(): View
    {
        return view('productos.create', ['producto' => new Producto] + $this->catalogos());
    }

    public function store(StoreProductoRequest $request): RedirectResponse
    {
        $producto = $this->servicio->crear($request->validated());

        return redirect()->route('productos.show', $producto->id)
            ->with('status', 'Producto creado correctamente.');
    }

    public function show(int $producto): View
    {
        $producto = Producto::with(['categoria', 'marca', 'unidadMedida', 'estadoProducto'])->findOrFail($producto);

        return view('productos.show', [
            'producto' => $producto,
            // Quienes surten la categoría del producto: a ellos se les compra.
            'proveedores' => $producto->categoria
                ? $producto->categoria->proveedores()->with('empresa.telefonos')->get()->sortBy('empresa.razon_social')->values()
                : collect(),
            // La última compra dice a quién se le compró de verdad, y a qué costo.
            'ultimaCompra' => DetalleCompra::with('compra')
                ->where('producto_id', $producto->id)
                ->whereHas('compra') // sin las compras en la papelera
                ->orderByDesc(Compra::select('fecha')->whereColumn('compras.id', 'detalle_compra.compra_id'))
                ->latest('id')
                ->first(),
        ]);
    }

    public function edit(int $producto): View
    {
        return view('productos.edit', ['producto' => Producto::findOrFail($producto)] + $this->catalogos());
    }

    public function update(UpdateProductoRequest $request, int $producto): RedirectResponse
    {
        $this->servicio->actualizar($producto, $request->validated());

        return redirect()->route('productos.show', $producto)
            ->with('status', 'Producto actualizado correctamente.');
    }

    public function destroy(int $producto): RedirectResponse
    {
        $this->servicio->eliminar($producto);

        return redirect()->route('productos.index')
            ->with('status', 'Producto enviado a la papelera.');
    }

    public function restore(int $producto): RedirectResponse
    {
        $this->servicio->restaurar($producto);

        return redirect()->route('productos.show', $producto)
            ->with('status', 'Producto restaurado correctamente.');
    }

    /**
     * Opciones activas para los selectores de filtros y formularios.
     *
     * @return array<string, Collection>
     */
    private function catalogos(): array
    {
        return [
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'nombre']),
            'unidades' => UnidadMedida::orderBy('nombre')->get(['id', 'nombre', 'abreviatura']),
            'estados' => EstadoProducto::orderBy('nombre')->get(['id', 'nombre']),
        ];
    }

    /** Código sugerido para un producto nuevo de la categoría: HE-0005. */
    public function siguienteCodigo(Request $request): JsonResponse
    {
        $datos = $request->validate(['categoria_id' => ['required', 'integer', 'exists:categorias,id']]);

        return response()->json(['codigo' => Categoria::findOrFail($datos['categoria_id'])->siguienteCodigo()]);
    }
}
