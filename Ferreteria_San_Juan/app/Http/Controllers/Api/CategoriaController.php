<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Categoria\IndexCategoriaRequest;
use App\Http\Requests\Categoria\StoreCategoriaRequest;
use App\Http\Requests\Categoria\UpdateCategoriaRequest;
use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use App\Queries\CategoriaQuery;
use App\Services\CategoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de categorías de productos (JSON, protegida con auth:sanctum).
 */
class CategoriaController extends Controller
{
    public function __construct(
        private CategoriaQuery $consulta,
        private CategoriaService $servicio,
    ) {}

    /** GET /api/categorias — paginado; q, proveedor_id, ver=eliminados. */
    public function index(IndexCategoriaRequest $request): AnonymousResourceCollection
    {
        return CategoriaResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/categorias/{id} — con cuántos productos tiene y quién la surte. */
    public function show(int $categoria): CategoriaResource
    {
        return new CategoriaResource(Categoria::with(CategoriaService::RELACIONES)->withCount('productos')->findOrFail($categoria));
    }

    /** POST /api/categorias — 201 */
    public function store(StoreCategoriaRequest $request): JsonResponse
    {
        return (new CategoriaResource($this->servicio->crear($request->validated())))->response()->setStatusCode(201);
    }

    /** PUT /api/categorias/{id} */
    public function update(UpdateCategoriaRequest $request, int $categoria): CategoriaResource
    {
        return new CategoriaResource($this->servicio->actualizar($categoria, $request->validated()));
    }

    /** DELETE /api/categorias/{id} — 204; 422 si todavía tiene productos. */
    public function destroy(int $categoria): Response
    {
        $this->servicio->eliminar($categoria);

        return response()->noContent();
    }

    /** POST /api/categorias/{id}/restaurar */
    public function restore(int $categoria): CategoriaResource
    {
        return new CategoriaResource($this->servicio->restaurar($categoria));
    }
}
