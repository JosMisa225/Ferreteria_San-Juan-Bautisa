<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cai\IndexCaiRequest;
use App\Http\Requests\Cai\StoreCaiRequest;
use App\Http\Requests\Cai\UpdateCaiRequest;
use App\Http\Resources\CaiResource;
use App\Models\Cai;
use App\Queries\CaiQuery;
use App\Services\CaiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de CAI (JSON, protegida con auth:sanctum).
 */
class CaiController extends Controller
{
    public function __construct(
        private CaiQuery $consulta,
        private CaiService $servicio,
    ) {}

    /** GET /api/cai — paginado con uso del rango; ver=eliminados para la papelera. */
    public function index(IndexCaiRequest $request): AnonymousResourceCollection
    {
        return CaiResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/cai/{id} */
    public function show(int $cai): CaiResource
    {
        return new CaiResource(Cai::conUso()->findOrFail($cai));
    }

    /** POST /api/cai — 201 */
    public function store(StoreCaiRequest $request): JsonResponse
    {
        return (new CaiResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/cai/{id} */
    public function update(UpdateCaiRequest $request, int $cai): CaiResource
    {
        return new CaiResource($this->servicio->actualizar($cai, $request->validated()));
    }

    /** POST /api/cai/{id}/activar — desactiva el que estuviera activo. */
    public function activar(int $cai): CaiResource
    {
        return new CaiResource($this->servicio->activar($cai));
    }

    /** DELETE /api/cai/{id} — borrado suave, 204; solo sin facturas. */
    public function destroy(int $cai): Response
    {
        $this->servicio->eliminar($cai);

        return response()->noContent();
    }

    /** POST /api/cai/{id}/restaurar — vuelve inactivo. */
    public function restore(int $cai): CaiResource
    {
        return new CaiResource($this->servicio->restaurar($cai));
    }
}
