<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cotizacion\IndexCotizacionRequest;
use App\Http\Requests\Cotizacion\StoreCotizacionRequest;
use App\Http\Requests\Cotizacion\UpdateCotizacionRequest;
use App\Models\Cotizacion;
use App\Models\EstadoCotizacion;
use App\Models\MetodoPago;
use App\Queries\CotizacionImpresaQuery;
use App\Queries\CotizacionQuery;
use App\Services\CotizacionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pantallas Blade (SSR) de cotizaciones. Misma consulta y servicio que la API.
 */
class CotizacionController extends Controller
{
    public function __construct(
        private CotizacionQuery $consulta,
        private CotizacionService $servicio,
    ) {}

    public function index(IndexCotizacionRequest $request): View
    {
        $filtros = $request->filtros();
        $cotizaciones = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('cotizaciones._tabla', compact('cotizaciones', 'filtros'));
        }

        return view('cotizaciones.index', [
            'cotizaciones' => $cotizaciones,
            'filtros' => $filtros,
            'estados' => EstadoCotizacion::orderBy('id')->get(['id', 'nombre']),
        ]);
    }

    public function create(): View
    {
        $cotizacion = new Cotizacion([
            'fecha' => now()->toDateString(),
            'fecha_vencimiento' => now()->addDays(15)->toDateString(),
        ]);

        return view('cotizaciones.create', ['cotizacion' => $cotizacion]);
    }

    public function store(StoreCotizacionRequest $request): RedirectResponse
    {
        $cotizacion = $this->servicio->crear($request->validated());

        return redirect()->route('cotizaciones.show', $cotizacion->id)
            ->with('status', "Cotización {$cotizacion->codigo} creada correctamente.");
    }

    public function show(int $cotizacion): View
    {
        Cotizacion::vencerAtrasadas();

        return view('cotizaciones.show', [
            // La venta se trae con su estado (también si se anuló y se envió a la papelera) para mostrar ambos estados.
            'cotizacion' => Cotizacion::with([
                'cliente.persona', 'cliente.empresa', 'empleado.persona', 'estado', 'detalles.producto.unidadMedida',
                'venta' => fn ($venta) => $venta->withTrashed()->with(['estado', 'factura.cai']),
            ])
                ->findOrFail($cotizacion),
            'metodos' => MetodoPago::orderBy('id')->get(['id', 'nombre']),
        ]);
    }

    /** Hoja para imprimir, guardar como PDF o enviar al cliente. */
    public function imprimir(CotizacionImpresaQuery $consulta, int $cotizacion): View
    {
        return view('cotizaciones.imprimir', $consulta->deCotizacion($cotizacion));
    }

    /** Descarga la cotización en PDF (dompdf), lista para enviar al cliente. */
    public function pdf(CotizacionImpresaQuery $consulta, int $cotizacion): Response
    {
        $datos = $consulta->deCotizacion($cotizacion);

        return Pdf::loadView('pdf.cotizacion', $datos)->setPaper('letter')->download("Cotizacion-{$datos['codigo']}.pdf");
    }

    public function edit(int $cotizacion): View|RedirectResponse
    {
        Cotizacion::vencerAtrasadas();
        $cotizacion = Cotizacion::with(['estado', 'detalles'])->findOrFail($cotizacion);

        if (! $cotizacion->esPendiente()) {
            return redirect()->route('cotizaciones.show', $cotizacion->id)
                ->withErrors(['cotizacion' => 'Solo se pueden editar cotizaciones en estado Pendiente.']);
        }

        return view('cotizaciones.edit', [
            'cotizacion' => $cotizacion,
            'estados' => EstadoCotizacion::whereNotIn('nombre', [Cotizacion::VENDIDA, Cotizacion::VENCIDA])->orderBy('id')->get(['id', 'nombre']),
        ]);
    }

    public function update(UpdateCotizacionRequest $request, int $cotizacion): RedirectResponse
    {
        $this->servicio->actualizar($cotizacion, $request->validated());

        return redirect()->route('cotizaciones.show', $cotizacion)
            ->with('status', 'Cotización actualizada correctamente.');
    }

    public function destroy(int $cotizacion): RedirectResponse
    {
        $this->servicio->eliminar($cotizacion);

        return redirect()->route('cotizaciones.index')
            ->with('status', 'Cotización enviada a la papelera.');
    }

    public function restore(int $cotizacion): RedirectResponse
    {
        $this->servicio->restaurar($cotizacion);

        return redirect()->route('cotizaciones.show', $cotizacion)
            ->with('status', 'Cotización restaurada correctamente.');
    }
}
