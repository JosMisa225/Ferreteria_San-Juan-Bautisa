<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Venta\AnularVentaRequest;
use App\Http\Requests\Venta\IndexVentaRequest;
use App\Http\Requests\Venta\StoreVentaRequest;
use App\Http\Requests\Venta\UpdateVentaRequest;
use App\Http\Resources\VentaResource;
use App\Models\Venta;
use App\Queries\FacturaQuery;
use App\Queries\VentaQuery;
use App\Services\VentaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de ventas (JSON, protegida con auth:sanctum).
 */
class VentaController extends Controller
{
    public function __construct(
        private VentaQuery $consulta,
        private VentaService $servicio,
    ) {}

    /** GET /api/ventas — paginado; ver=eliminados para la papelera. */
    public function index(IndexVentaRequest $request): AnonymousResourceCollection
    {
        return VentaResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** GET /api/ventas/{id} — con líneas, empleado y factura. */
    public function show(int $venta): VentaResource
    {
        return new VentaResource(Venta::with(VentaService::RELACIONES)->findOrFail($venta));
    }

    /** Descarga la factura en PDF (dompdf); 404 si la venta no tiene factura. */
    public function facturaPdf(FacturaQuery $facturas, int $venta): Response
    {
        $datos = $facturas->deVenta($venta);

        return Pdf::loadView('pdf.factura', $datos)->setPaper('letter')->download("Factura-{$datos['numero']}.pdf");
    }

    /** GET /api/ventas/{venta}/factura — todo lo que se imprime; 404 si no tiene factura. */
    public function factura(FacturaQuery $facturas, int $venta): JsonResponse
    {
        $factura = $facturas->deVenta($venta);
        $factura['fecha_emision'] = $factura['fecha_emision']->toIso8601String();
        $factura['cai']['fecha_limite_emision'] = $factura['cai']['fecha_limite_emision']->toDateString();

        return response()->json(['data' => $factura]);
    }

    /** POST /api/ventas — 201; directa o desde cotización. */
    public function store(StoreVentaRequest $request): JsonResponse
    {
        return (new VentaResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** POST /api/ventas/{id}/anular {motivo} — guarda el motivo y devuelve el inventario. */
    public function anular(AnularVentaRequest $request, int $venta): VentaResource
    {
        return new VentaResource($this->servicio->anular($venta, $request->validated('motivo')));
    }

    /** DELETE /api/ventas/{id} — borrado suave de una venta anulada, 204. */
    /** PUT /api/ventas/{id} — corrige el cobro y la observación; las líneas no cambian. */
    public function update(UpdateVentaRequest $request, int $venta): VentaResource
    {
        return new VentaResource($this->servicio->actualizar($venta, $request->validated()));
    }

    public function destroy(int $venta): Response
    {
        $this->servicio->eliminar($venta);

        return response()->noContent();
    }

    /** POST /api/ventas/{id}/restaurar */
    public function restore(int $venta): VentaResource
    {
        return new VentaResource($this->servicio->restaurar($venta));
    }
}
