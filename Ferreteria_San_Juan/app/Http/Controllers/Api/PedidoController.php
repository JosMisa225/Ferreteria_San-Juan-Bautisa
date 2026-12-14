<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pedido\AsignarRutaRequest;
use App\Http\Requests\Pedido\IndexPedidoRequest;
use App\Http\Requests\Pedido\NoRecibidoRequest;
use App\Http\Requests\Pedido\RutaNuevaRequest;
use App\Http\Requests\Pedido\StorePedidoRequest;
use App\Http\Requests\Pedido\UpdatePedidoRequest;
use App\Http\Resources\PedidoResource;
use App\Models\Pedido;
use App\Queries\PedidoQuery;
use App\Services\PedidoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de pedidos (auth:sanctum).
 */
class PedidoController extends Controller
{
    public function __construct(
        private PedidoQuery $consulta,
        private PedidoService $servicio,
    ) {}

    /** GET /api/pedidos — paginado, con búsqueda y filtros. */
    public function index(IndexPedidoRequest $request): AnonymousResourceCollection
    {
        return PedidoResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/pedidos/catalogos — estados, tipos de entrega, métodos de pago y rutas programadas. */
    public function catalogos(): JsonResponse
    {
        return response()->json(['data' => [
            'estados' => $this->consulta->estados()->map->only(['id', 'nombre']),
            'tipos_entrega' => $this->consulta->tiposEntrega()->map->only(['id', 'nombre']),
            'metodos_pago' => $this->consulta->metodosPago()->map->only(['id', 'nombre']),
            'rutas_programadas' => $this->consulta->rutasProgramadas()->map(fn ($r) => [
                'id' => $r->id, 'codigo' => $r->codigo, 'fecha' => $r->fecha->toDateString(), 'vehiculo' => $r->vehiculo?->descripcion(),
                'ciudad' => $r->pedidos->first()?->direccion?->ciudad, // null: aún no lleva pedidos, acepta cualquier ciudad
            ]),
        ]]);
    }

    /** GET /api/pedidos/{id} */
    public function show(int $pedido): PedidoResource
    {
        return new PedidoResource(Pedido::with(PedidoService::RELACIONES)->findOrFail($pedido));
    }

    /** POST /api/pedidos — 201. */
    public function store(StorePedidoRequest $request): JsonResponse
    {
        return (new PedidoResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/pedidos/{id} — reemplazo completo, líneas incluidas. */
    public function update(UpdatePedidoRequest $request, int $pedido): PedidoResource
    {
        return new PedidoResource($this->servicio->actualizar($pedido, $request->validated()));
    }

    /** PUT /api/pedidos/{id}/ruta — asigna una ruta programada, o la quita con null. */
    public function asignarRuta(AsignarRutaRequest $request, int $pedido): PedidoResource
    {
        return new PedidoResource($this->servicio->asignarRuta($pedido, $request->validated('ruta_id')));
    }

    /** POST /api/pedidos/{id}/ruta-nueva — crea una ruta programada (vehículo y fecha) con este pedido. */
    public function rutaNueva(RutaNuevaRequest $request, int $pedido): PedidoResource
    {
        return new PedidoResource($this->servicio->asignarRutaNueva($pedido, $request->validated()));
    }

    /** POST /api/pedidos/{id}/preparar */
    public function preparar(int $pedido): PedidoResource
    {
        return new PedidoResource($this->servicio->preparar($pedido));
    }

    /** POST /api/pedidos/{id}/entregar — a domicilio: repartidor o conductor de la ruta; en tienda: cajero o bodeguero. */
    public function entregar(int $pedido): PedidoResource
    {
        return new PedidoResource($this->servicio->entregar($pedido));
    }

    /** POST /api/pedidos/{id}/regresar — Preparando → Recibido (se preparó por error). */
    public function regresar(int $pedido): PedidoResource
    {
        return new PedidoResource($this->servicio->regresar($pedido));
    }

    /** POST /api/pedidos/{id}/no-recibido {observacion?} — llegaron y nadie lo recibió (repartidor o conductor de la ruta). */
    public function noRecibido(NoRecibidoRequest $request, int $pedido): PedidoResource
    {
        return new PedidoResource($this->servicio->noRecibido($pedido, $request->validated('observacion')));
    }

    /** POST /api/pedidos/{id}/cancelar */
    public function cancelar(int $pedido): PedidoResource
    {
        return new PedidoResource($this->servicio->cancelar($pedido));
    }

    /** DELETE /api/pedidos/{id} — 204. */
    public function destroy(int $pedido): Response
    {
        $this->servicio->eliminar($pedido);

        return response()->noContent();
    }

    /** POST /api/pedidos/{id}/restaurar */
    public function restore(int $pedido): PedidoResource
    {
        return new PedidoResource($this->servicio->restaurar($pedido));
    }
}
