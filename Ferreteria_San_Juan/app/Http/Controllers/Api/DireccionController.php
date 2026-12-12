<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Direccion\IndexDireccionRequest;
use App\Http\Requests\Direccion\StoreDireccionRequest;
use App\Http\Requests\Direccion\UpdateDireccionRequest;
use App\Http\Resources\DireccionResource;
use App\Models\DireccionCliente;
use App\Queries\DireccionQuery;
use App\Services\DireccionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de direcciones de entrega de clientes (auth:sanctum).
 */
class DireccionController extends Controller
{
    public function __construct(
        private DireccionQuery $consulta,
        private DireccionService $servicio,
    ) {}

    /** GET /api/direcciones — paginado; cliente_id para las de un cliente. */
    public function index(IndexDireccionRequest $request): AnonymousResourceCollection
    {
        return DireccionResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/direcciones/{id} */
    public function show(int $direccion): DireccionResource
    {
        return new DireccionResource(DireccionCliente::with(DireccionService::RELACIONES)->findOrFail($direccion));
    }

    /** POST /api/direcciones — 201. */
    public function store(StoreDireccionRequest $request): JsonResponse
    {
        return (new DireccionResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/direcciones/{id} — el cliente no cambia. */
    public function update(UpdateDireccionRequest $request, int $direccion): DireccionResource
    {
        return new DireccionResource($this->servicio->actualizar($direccion, $request->validated()));
    }

    /** DELETE /api/direcciones/{id} — 204. */
    public function destroy(int $direccion): Response
    {
        $this->servicio->eliminar($direccion);

        return response()->noContent();
    }

    /** POST /api/direcciones/{id}/restaurar */
    public function restore(int $direccion): DireccionResource
    {
        return new DireccionResource($this->servicio->restaurar($direccion));
    }
}
