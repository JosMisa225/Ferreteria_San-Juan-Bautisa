<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cotizacion\IndexCotizacionRequest;
use App\Http\Requests\Cotizacion\StoreCotizacionRequest;
use App\Http\Requests\Cotizacion\UpdateCotizacionRequest;
use App\Http\Resources\CotizacionResource;
use App\Models\Cotizacion;
use App\Queries\CotizacionImpresaQuery;
use App\Queries\CotizacionQuery;
use App\Services\CotizacionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API de cotizaciones (JSON, protegida con auth:sanctum).
 */
class CotizacionController extends Controller
{
    public function __construct(
        private CotizacionQuery $consulta,
        private CotizacionService $servicio,
    ) {}

    /** GET /api/cotizaciones — paginado con total; ver=eliminados para la papelera. */
    public function index(IndexCotizacionRequest $request): AnonymousResourceCollection
    {
        return CotizacionResource::collection($this->consulta->paginar($request->filtros()));
    }

    /** Descarga la cotización en PDF (dompdf), lista para enviar al cliente. */
    public function pdf(CotizacionImpresaQuery $consulta, int $cotizacion): Response
    {
        $datos = $consulta->deCotizacion($cotizacion);

        return Pdf::loadView('pdf.cotizacion', $datos)->setPaper('letter')->download("Cotizacion-{$datos['codigo']}.pdf");
    }

    /** GET /api/cotizaciones/{id}/imprimir — todo lo que lleva la hoja impresa (con ISV y total en letras). */
    public function imprimir(CotizacionImpresaQuery $consulta, int $cotizacion): JsonResponse
    {
        $datos = $consulta->deCotizacion($cotizacion);
        $datos['fecha'] = $datos['fecha']->toDateString();
        $datos['fecha_vencimiento'] = $datos['fecha_vencimiento']->toDateString();

        return response()->json(['data' => $datos]);
    }

    /** GET /api/cotizaciones/{id} — con líneas, empleado y total. */
    public function show(int $cotizacion): CotizacionResource
    {
        Cotizacion::vencerAtrasadas();

        return new CotizacionResource(
            Cotizacion::with(['cliente.persona', 'cliente.empresa', 'empleado.persona', 'estado', 'detalles.producto'])->findOrFail($cotizacion)
        );
    }

    /** POST /api/cotizaciones — 201, estado Pendiente */
    public function store(StoreCotizacionRequest $request): JsonResponse
    {
        return (new CotizacionResource($this->servicio->crear($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    /** PUT /api/cotizaciones/{id} — reemplaza datos y líneas (solo Pendiente) */
    public function update(UpdateCotizacionRequest $request, int $cotizacion): CotizacionResource
    {
        return new CotizacionResource($this->servicio->actualizar($cotizacion, $request->validated()));
    }

    /** DELETE /api/cotizaciones/{id} — borrado suave, 204 */
    public function destroy(int $cotizacion): Response
    {
        $this->servicio->eliminar($cotizacion);

        return response()->noContent();
    }

    /** POST /api/cotizaciones/{id}/restaurar */
    public function restore(int $cotizacion): CotizacionResource
    {
        return new CotizacionResource($this->servicio->restaurar($cotizacion));
    }
}
