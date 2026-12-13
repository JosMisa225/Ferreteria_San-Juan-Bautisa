<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UnidadMedida\IndexUnidadMedidaRequest;
use App\Http\Requests\UnidadMedida\StoreUnidadMedidaRequest;
use App\Http\Requests\UnidadMedida\UpdateUnidadMedidaRequest;
use App\Http\Resources\UnidadMedidaResource;
use App\Models\UnidadMedida;
use App\Queries\UnidadMedidaQuery;
use App\Services\UnidadMedidaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de unidades de medida (JSON, protegida con auth:sanctum). Solo administrador.
 */
class UnidadMedidaController extends Controller
{
    public function __construct(
        private UnidadMedidaQuery $consulta,
        private UnidadMedidaService $servicio,
    ) {}

    /** GET /api/unidades — paginado; q, ver=eliminados. */
    public function index(IndexUnidadMedidaRequest $request): AnonymousResourceCollection
    {
        return UnidadMedidaResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/unidades/{id} — con cuántos productos se venden en ella. */
    public function show(int $unidad): UnidadMedidaResource
    {
        return new UnidadMedidaResource(UnidadMedida::withCount('productos')->findOrFail($unidad));
    }

    /** POST /api/unidades — 201 */
    public function store(StoreUnidadMedidaRequest $request): JsonResponse
    {
        return (new UnidadMedidaResource($this->servicio->crear($request->validated())))->response()->setStatusCode(201);
    }

    /** PUT /api/unidades/{id} */
    public function update(UpdateUnidadMedidaRequest $request, int $unidad): UnidadMedidaResource
    {
        return new UnidadMedidaResource($this->servicio->actualizar($unidad, $request->validated()));
    }

    /** DELETE /api/unidades/{id} — 204; 422 si algún producto activo la usa. */
    public function destroy(int $unidad): Response
    {
        $this->servicio->eliminar($unidad);

        return response()->noContent();
    }

    /** POST /api/unidades/{id}/restaurar */
    public function restore(int $unidad): UnidadMedidaResource
    {
        return new UnidadMedidaResource($this->servicio->restaurar($unidad));
    }
}
