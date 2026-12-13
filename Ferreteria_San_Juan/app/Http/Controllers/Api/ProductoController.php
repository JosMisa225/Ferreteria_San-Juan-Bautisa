<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Producto\IndexProductoRequest;
use App\Http\Requests\Producto\StoreProductoRequest;
use App\Http\Requests\Producto\UpdateProductoRequest;
use App\Http\Resources\ProductoResource;
use App\Models\Categoria;
use App\Models\Producto;
use App\Queries\ProductoQuery;
use App\Services\ProductoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de productos (JSON, protegida con auth:sanctum).
 */
class ProductoController extends Controller
{
    public function __construct(
        private ProductoQuery $consulta,
        private ProductoService $servicio,
    ) {}

    /** GET /api/productos — paginado; ver=eliminados para la papelera. */
    public function index(IndexProductoRequest $request): AnonymousResourceCollection
    {
        return ProductoResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/productos/{id} */
    public function show(int $producto): ProductoResource
    {
        return new ProductoResource(
            Producto::with(['categoria', 'marca', 'unidadMedida', 'estadoProducto'])->findOrFail($producto)
        );
    }

    /** POST /api/productos — 201 */
    public function store(StoreProductoRequest $request): JsonResponse
    {
        $producto = $this->servicio->crear($request->validated());

        return (new ProductoResource($producto->load(['categoria', 'marca', 'unidadMedida', 'estadoProducto'])))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/productos/{id} — actualización completa */
    public function update(UpdateProductoRequest $request, int $producto): ProductoResource
    {
        $actualizado = $this->servicio->actualizar($producto, $request->validated());

        return new ProductoResource($actualizado->load(['categoria', 'marca', 'unidadMedida', 'estadoProducto']));
    }

    /** DELETE /api/productos/{id} — borrado suave, 204 sin cuerpo */
    public function destroy(int $producto): Response
    {
        $this->servicio->eliminar($producto);

        return response()->noContent();
    }

    /** POST /api/productos/{id}/restaurar */
    public function restore(int $producto): ProductoResource
    {
        $restaurado = $this->servicio->restaurar($producto);

        return new ProductoResource($restaurado->load(['categoria', 'marca', 'unidadMedida', 'estadoProducto']));
    }

    /** Código sugerido para un producto nuevo de la categoría: HE-0005. */
    public function siguienteCodigo(Request $request): JsonResponse
    {
        $datos = $request->validate(['categoria_id' => ['required', 'integer', 'exists:categorias,id']]);

        return response()->json(['codigo' => Categoria::findOrFail($datos['categoria_id'])->siguienteCodigo()]);
    }
}
