<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventario\IndexMovimientoRequest;
use App\Http\Requests\Inventario\StoreAjusteRequest;
use App\Http\Requests\Inventario\UpdateAjusteRequest;
use App\Http\Resources\MovimientoResource;
use App\Models\MovimientoInventario;
use App\Queries\MovimientoQuery;
use App\Services\AjusteInventarioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API del kardex (JSON, protegida con auth:sanctum): consulta de movimientos
 * y ajustes manuales.
 */
class InventarioController extends Controller
{
    public function __construct(
        private MovimientoQuery $consulta,
        private AjusteInventarioService $servicio,
    ) {}

    /** GET /api/inventario — paginado; con producto_id incluye el saldo. */
    public function index(IndexMovimientoRequest $request): AnonymousResourceCollection
    {
        return MovimientoResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/inventario/{id} */
    public function show(int $movimiento): MovimientoResource
    {
        return new MovimientoResource(MovimientoInventario::with(AjusteInventarioService::RELACIONES)->findOrFail($movimiento));
    }

    /** POST /api/inventario — ajuste manual, 201. */
    public function store(StoreAjusteRequest $request): JsonResponse
    {
        return (new MovimientoResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/inventario/{id} — solo el motivo de un ajuste. */
    public function update(UpdateAjusteRequest $request, int $movimiento): MovimientoResource
    {
        return new MovimientoResource($this->servicio->actualizar($movimiento, $request->validated()));
    }

    /** DELETE /api/inventario/{id} — papelera; deshace el ajuste, 204. */
    public function destroy(int $movimiento): Response
    {
        $this->servicio->eliminar($movimiento);

        return response()->noContent();
    }

    /** POST /api/inventario/{id}/restaurar — vuelve a aplicar el ajuste. */
    public function restore(int $movimiento): MovimientoResource
    {
        return new MovimientoResource($this->servicio->restaurar($movimiento));
    }
}
