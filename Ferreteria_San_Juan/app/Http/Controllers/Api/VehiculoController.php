<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vehiculo\IndexVehiculoRequest;
use App\Http\Requests\Vehiculo\StoreVehiculoRequest;
use App\Http\Requests\Vehiculo\UpdateVehiculoRequest;
use App\Http\Resources\VehiculoResource;
use App\Models\Vehiculo;
use App\Queries\VehiculoQuery;
use App\Services\VehiculoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de vehículos de reparto (auth:sanctum).
 */
class VehiculoController extends Controller
{
    public function __construct(
        private VehiculoQuery $consulta,
        private VehiculoService $servicio,
    ) {}

    /** GET /api/vehiculos — paginado, con búsqueda y filtros. */
    public function index(IndexVehiculoRequest $request): AnonymousResourceCollection
    {
        return VehiculoResource::collection($this->consulta->paginar($request->filtros()));
    }

    /**
     * GET /api/vehiculos/catalogos — tipos, marcas, modelos (con su tipo) y colores para llenar un formulario.
     */
    public function catalogos(): JsonResponse
    {
        return response()->json(['data' => [
            'tipos' => $this->consulta->tipos()->map->only(['id', 'nombre']),
            'marcas' => $this->consulta->marcas()->map->only(['id', 'nombre']),
            'modelos' => $this->consulta->modelos()->map->only(['id', 'marca_vehiculo_id', 'tipo_vehiculo_id', 'nombre']),
            'colores' => Vehiculo::COLORES,
            'anio' => ['minimo' => Vehiculo::ANIO_MINIMO, 'maximo' => now()->year + 1],
        ]]);
    }

    /** GET /api/vehiculos/{id} */
    public function show(int $vehiculo): VehiculoResource
    {
        return new VehiculoResource(Vehiculo::with(VehiculoService::RELACIONES)->findOrFail($vehiculo));
    }

    /** POST /api/vehiculos — 201. */
    public function store(StoreVehiculoRequest $request): JsonResponse
    {
        return (new VehiculoResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/vehiculos/{id} — reemplazo completo. */
    public function update(UpdateVehiculoRequest $request, int $vehiculo): VehiculoResource
    {
        return new VehiculoResource($this->servicio->actualizar($vehiculo, $request->validated()));
    }

    /** DELETE /api/vehiculos/{id} — 204. */
    public function destroy(int $vehiculo): Response
    {
        $this->servicio->eliminar($vehiculo);

        return response()->noContent();
    }

    /** POST /api/vehiculos/{id}/restaurar */
    public function restore(int $vehiculo): VehiculoResource
    {
        return new VehiculoResource($this->servicio->restaurar($vehiculo));
    }
}
