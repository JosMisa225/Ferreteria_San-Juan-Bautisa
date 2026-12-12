<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cliente\IndexClienteRequest;
use App\Http\Requests\Cliente\StoreClienteRequest;
use App\Http\Requests\Cliente\UpdateClienteRequest;
use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use App\Queries\ClienteQuery;
use App\Services\ClienteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de clientes (JSON, protegida con auth:sanctum).
 */
class ClienteController extends Controller
{
    public function __construct(
        private ClienteQuery $consulta,
        private ClienteService $servicio,
    ) {}

    /** GET /api/clientes — paginado; ver=eliminados para la papelera. */
    public function index(IndexClienteRequest $request): AnonymousResourceCollection
    {
        return ClienteResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/clientes/{id} — incluye sus direcciones activas. */
    public function show(int $cliente): ClienteResource
    {
        return new ClienteResource(Cliente::with(['persona', 'empresa', 'direcciones'])->findOrFail($cliente));
    }

    /** POST /api/clientes — 201 */
    public function store(StoreClienteRequest $request): JsonResponse
    {
        return (new ClienteResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/clientes/{id} — reemplazo completo de los datos */
    public function update(UpdateClienteRequest $request, int $cliente): ClienteResource
    {
        return new ClienteResource($this->servicio->actualizar($cliente, $request->validated()));
    }

    /** DELETE /api/clientes/{id} — borrado suave, 204 */
    public function destroy(int $cliente): Response
    {
        $this->servicio->eliminar($cliente);

        return response()->noContent();
    }

    /** POST /api/clientes/{id}/restaurar */
    public function restore(int $cliente): ClienteResource
    {
        return new ClienteResource($this->servicio->restaurar($cliente));
    }
}
