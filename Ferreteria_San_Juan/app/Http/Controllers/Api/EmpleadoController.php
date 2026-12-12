<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empleado\IndexEmpleadoRequest;
use App\Http\Requests\Empleado\StoreEmpleadoRequest;
use App\Http\Requests\Empleado\UpdateEmpleadoRequest;
use App\Http\Resources\EmpleadoResource;
use App\Models\Empleado;
use App\Queries\EmpleadoQuery;
use App\Services\EmpleadoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de empleados y cuentas (auth:sanctum + solo Administrador).
 */
class EmpleadoController extends Controller
{
    public function __construct(
        private EmpleadoQuery $consulta,
        private EmpleadoService $servicio,
    ) {}

    /** GET /api/empleados — paginado; ver=eliminados para la papelera. */
    public function index(IndexEmpleadoRequest $request): AnonymousResourceCollection
    {
        return EmpleadoResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/empleados/{id} */
    public function show(int $empleado): EmpleadoResource
    {
        return new EmpleadoResource(Empleado::with(EmpleadoService::RELACIONES)->findOrFail($empleado));
    }

    /** POST /api/empleados — 201; con crear_cuenta=true crea también su cuenta. */
    public function store(StoreEmpleadoRequest $request): JsonResponse
    {
        return (new EmpleadoResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/empleados/{id} — password vacío conserva la actual. */
    public function update(UpdateEmpleadoRequest $request, int $empleado): EmpleadoResource
    {
        return new EmpleadoResource($this->servicio->actualizar($empleado, $request->validated()));
    }

    /** DELETE /api/empleados/{id} — papelera y fin del acceso, 204. */
    public function destroy(int $empleado): Response
    {
        $this->servicio->eliminar($empleado);

        return response()->noContent();
    }

    /** POST /api/empleados/{id}/restaurar — devuelve el acceso. */
    public function restore(int $empleado): EmpleadoResource
    {
        return new EmpleadoResource($this->servicio->restaurar($empleado));
    }
}
