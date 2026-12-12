<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Proveedor\IndexProveedorRequest;
use App\Http\Requests\Proveedor\StoreContactoRequest;
use App\Http\Requests\Proveedor\StoreProveedorRequest;
use App\Http\Requests\Proveedor\UpdateProveedorRequest;
use App\Http\Resources\ContactoResource;
use App\Http\Resources\ProveedorResource;
use App\Models\Proveedor;
use App\Queries\ProveedorQuery;
use App\Services\ProveedorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de proveedores y sus contactos (JSON, protegida con auth:sanctum).
 */
class ProveedorController extends Controller
{
    public function __construct(
        private ProveedorQuery $consulta,
        private ProveedorService $servicio,
    ) {}

    /** GET /api/proveedores — paginado; ver=eliminados para la papelera. */
    public function index(IndexProveedorRequest $request): AnonymousResourceCollection
    {
        return ProveedorResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/proveedores/{id} — con teléfonos y contactos. */
    public function show(int $proveedor): ProveedorResource
    {
        return new ProveedorResource(Proveedor::with(ProveedorService::RELACIONES)->findOrFail($proveedor));
    }

    /** POST /api/proveedores — 201 */
    public function store(StoreProveedorRequest $request): JsonResponse
    {
        return (new ProveedorResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/proveedores/{id} — reemplaza datos de la empresa y teléfonos. */
    public function update(UpdateProveedorRequest $request, int $proveedor): ProveedorResource
    {
        return new ProveedorResource($this->servicio->actualizar($proveedor, $request->validated()));
    }

    /** DELETE /api/proveedores/{id} — borrado suave, 204 */
    public function destroy(int $proveedor): Response
    {
        $this->servicio->eliminar($proveedor);

        return response()->noContent();
    }

    /** POST /api/proveedores/{id}/restaurar */
    public function restore(int $proveedor): ProveedorResource
    {
        return new ProveedorResource($this->servicio->restaurar($proveedor));
    }

    /** POST /api/proveedores/{id}/contactos — 201 */
    public function agregarContacto(StoreContactoRequest $request, int $proveedor): JsonResponse
    {
        return (new ContactoResource($this->servicio->agregarContacto($proveedor, $request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** DELETE /api/proveedores/{id}/contactos/{contacto} — 204 */
    public function quitarContacto(int $proveedor, int $contacto): Response
    {
        $this->servicio->quitarContacto($proveedor, $contacto);

        return response()->noContent();
    }
}
