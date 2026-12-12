<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compra\IndexCompraRequest;
use App\Http\Requests\Compra\StoreCompraRequest;
use App\Http\Requests\Compra\UpdateCompraRequest;
use App\Http\Resources\CompraResource;
use App\Models\Compra;
use App\Queries\CompraQuery;
use App\Services\CompraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de compras (JSON, protegida con auth:sanctum).
 */
class CompraController extends Controller
{
    public function __construct(
        private CompraQuery $consulta,
        private CompraService $servicio,
    ) {}

    /** GET /api/compras — paginado; ver=eliminados para la papelera. */
    public function index(IndexCompraRequest $request): AnonymousResourceCollection
    {
        return CompraResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/compras/{id} — con líneas. */
    public function show(int $compra): CompraResource
    {
        return new CompraResource(Compra::with(CompraService::RELACIONES)->findOrFail($compra));
    }

    /** POST /api/compras — 201; suma la existencia de cada producto. */
    public function store(StoreCompraRequest $request): JsonResponse
    {
        return (new CompraResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/compras/{id} — solo el encabezado. */
    public function update(UpdateCompraRequest $request, int $compra): CompraResource
    {
        return new CompraResource($this->servicio->actualizar($compra, $request->validated()));
    }

    /** DELETE /api/compras/{id} — papelera y reversión de existencia, 204. */
    public function destroy(int $compra): Response
    {
        $this->servicio->eliminar($compra);

        return response()->noContent();
    }

    /** POST /api/compras/{id}/restaurar — vuelve a sumar la existencia. */
    public function restore(int $compra): CompraResource
    {
        return new CompraResource($this->servicio->restaurar($compra));
    }
}
