<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ruta\IndexRutaRequest;
use App\Http\Requests\Ruta\StoreRutaRequest;
use App\Http\Requests\Ruta\UpdateRutaRequest;
use App\Http\Resources\RutaResource;
use App\Models\Ruta;
use App\Queries\RutaQuery;
use App\Services\RutaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de rutas de reparto (auth:sanctum).
 */
class RutaController extends Controller
{
    public function __construct(
        private RutaQuery $consulta,
        private RutaService $servicio,
    ) {}

    /** GET /api/rutas — paginado, con búsqueda y filtros. */
    public function index(IndexRutaRequest $request): AnonymousResourceCollection
    {
        return RutaResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/rutas/catalogos — estados, roles, vehículos y empleados para llenar un formulario. */
    public function catalogos(): JsonResponse
    {
        return response()->json(['data' => [
            'estados' => $this->consulta->estados()->map->only(['id', 'nombre']),
            'roles' => $this->consulta->roles()->map->only(['id', 'nombre']),
            'vehiculos' => $this->consulta->vehiculos()->map(fn ($v) => ['id' => $v->id, 'descripcion' => $v->descripcion()]),
            'empleados' => $this->consulta->empleados()->map(fn ($e) => [
                'id' => $e->id,
                'nombre' => trim("{$e->persona?->nombre} {$e->persona?->apellido}"),
                'cargo' => $e->cargo?->nombre,
            ]),
        ]]);
    }

    /** GET /api/rutas/{id} */
    public function show(int $ruta): RutaResource
    {
        return new RutaResource(Ruta::with(RutaService::RELACIONES)->findOrFail($ruta));
    }

    /** POST /api/rutas — 201. */
    public function store(StoreRutaRequest $request): JsonResponse
    {
        return (new RutaResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/rutas/{id} — reemplazo completo, personal incluido. */
    public function update(UpdateRutaRequest $request, int $ruta): RutaResource
    {
        return new RutaResource($this->servicio->actualizar($ruta, $request->validated()));
    }

    /** POST /api/rutas/{id}/iniciar */
    public function iniciar(int $ruta): RutaResource
    {
        return new RutaResource($this->servicio->iniciar($ruta));
    }

    /** POST /api/rutas/{id}/finalizar */
    public function finalizar(int $ruta): RutaResource
    {
        return new RutaResource($this->servicio->finalizar($ruta));
    }

    /** POST /api/rutas/{id}/cancelar */
    public function cancelar(int $ruta): RutaResource
    {
        return new RutaResource($this->servicio->cancelar($ruta));
    }

    /** DELETE /api/rutas/{id} — 204. */
    public function destroy(int $ruta): Response
    {
        $this->servicio->eliminar($ruta);

        return response()->noContent();
    }

    /** POST /api/rutas/{id}/restaurar */
    public function restore(int $ruta): RutaResource
    {
        return new RutaResource($this->servicio->restaurar($ruta));
    }
}
