<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marca\IndexMarcaRequest;
use App\Http\Requests\Marca\StoreMarcaRequest;
use App\Http\Requests\Marca\UpdateMarcaRequest;
use App\Http\Resources\MarcaResource;
use App\Models\Marca;
use App\Queries\MarcaQuery;
use App\Services\MarcaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de marcas de productos (JSON, protegida con auth:sanctum).
 */
class MarcaController extends Controller
{
    public function __construct(
        private MarcaQuery $consulta,
        private MarcaService $servicio,
    ) {}

    /** GET /api/marcas — paginado; q, proveedor_id, ver=eliminados. */
    public function index(IndexMarcaRequest $request): AnonymousResourceCollection
    {
        return MarcaResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/marcas/{id} — con cuántos productos la usan y quién la distribuye. */
    public function show(int $marca): MarcaResource
    {
        return new MarcaResource(Marca::with(MarcaService::RELACIONES)->withCount('productos')->findOrFail($marca));
    }

    /** POST /api/marcas — 201 */
    public function store(StoreMarcaRequest $request): JsonResponse
    {
        return (new MarcaResource($this->servicio->crear($request->validated())))->response()->setStatusCode(201);
    }

    /** PUT /api/marcas/{id} */
    public function update(UpdateMarcaRequest $request, int $marca): MarcaResource
    {
        return new MarcaResource($this->servicio->actualizar($marca, $request->validated()));
    }

    /** DELETE /api/marcas/{id} — 204; 422 si todavía la usan productos. */
    public function destroy(int $marca): Response
    {
        $this->servicio->eliminar($marca);

        return response()->noContent();
    }

    /** POST /api/marcas/{id}/restaurar */
    public function restore(int $marca): MarcaResource
    {
        return new MarcaResource($this->servicio->restaurar($marca));
    }
}
