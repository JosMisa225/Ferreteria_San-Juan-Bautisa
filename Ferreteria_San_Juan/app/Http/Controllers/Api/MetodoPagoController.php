<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MetodoPago\IndexMetodoPagoRequest;
use App\Http\Requests\MetodoPago\StoreMetodoPagoRequest;
use App\Http\Requests\MetodoPago\UpdateMetodoPagoRequest;
use App\Http\Resources\MetodoPagoResource;
use App\Models\MetodoPago;
use App\Queries\MetodoPagoQuery;
use App\Services\MetodoPagoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de métodos de pago (JSON, protegida con auth:sanctum). Solo administrador.
 */
class MetodoPagoController extends Controller
{
    public function __construct(
        private MetodoPagoQuery $consulta,
        private MetodoPagoService $servicio,
    ) {}

    /** GET /api/metodos-pago — paginado; q, ver=eliminados. */
    public function index(IndexMetodoPagoRequest $request): AnonymousResourceCollection
    {
        return MetodoPagoResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/metodos-pago/{id} — con cuántas ventas y pedidos lo usaron. */
    public function show(int $metodo): MetodoPagoResource
    {
        return new MetodoPagoResource(MetodoPago::withCount(MetodoPagoService::CONTEOS)->findOrFail($metodo));
    }

    /** POST /api/metodos-pago — 201 */
    public function store(StoreMetodoPagoRequest $request): JsonResponse
    {
        return (new MetodoPagoResource($this->servicio->crear($request->validated())))->response()->setStatusCode(201);
    }

    /** PUT /api/metodos-pago/{id} */
    public function update(UpdateMetodoPagoRequest $request, int $metodo): MetodoPagoResource
    {
        return new MetodoPagoResource($this->servicio->actualizar($metodo, $request->validated()));
    }

    /** DELETE /api/metodos-pago/{id} — 204; 422 si es Efectivo; las ventas anteriores lo conservan. */
    public function destroy(int $metodo): Response
    {
        $this->servicio->eliminar($metodo);

        return response()->noContent();
    }

    /** POST /api/metodos-pago/{id}/restaurar */
    public function restore(int $metodo): MetodoPagoResource
    {
        return new MetodoPagoResource($this->servicio->restaurar($metodo));
    }
}
