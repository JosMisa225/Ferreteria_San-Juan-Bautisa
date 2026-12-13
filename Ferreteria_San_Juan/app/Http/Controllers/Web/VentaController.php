<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Venta\AnularVentaRequest;
use App\Http\Requests\Venta\IndexVentaRequest;
use App\Http\Requests\Venta\StoreVentaRequest;
use App\Http\Requests\Venta\UpdateVentaRequest;
use App\Models\Categoria;
use App\Models\EstadoVenta;
use App\Models\MetodoPago;
use App\Models\Venta;
use App\Queries\FacturaQuery;
use App\Queries\VentaQuery;
use App\Services\PedidoService;
use App\Services\VentaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pantallas Blade (SSR) de ventas. Misma consulta y servicio que la API.
 */
class VentaController extends Controller
{
    public function __construct(
        private VentaQuery $consulta,
        private VentaService $servicio,
    ) {}

    public function index(IndexVentaRequest $request): View
    {
        $filtros = $request->filtros();
        $ventas = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('ventas._tabla', compact('ventas', 'filtros'));
        }

        return view('ventas.index', [
            'ventas' => $ventas,
            'filtros' => $filtros,
            'estados' => EstadoVenta::orderBy('id')->get(['id', 'nombre']),
            'metodos' => MetodoPago::orderBy('id')->get(['id', 'nombre']),
            'indicadores' => $this->consulta->indicadores(),
            'anulada' => EstadoVenta::where('nombre', Venta::ANULADA)->value('id'),
        ]);
    }

    public function create(): View
    {
        return view('ventas.create', [
            'metodos' => MetodoPago::orderBy('id')->get(['id', 'nombre']),
            'isv' => (float) config('ferreteria.isv'),
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function store(StoreVentaRequest $request): RedirectResponse
    {
        $venta = $this->servicio->crear($request->validated());

        $mensaje = $venta->factura
            ? "Venta registrada. Factura {$venta->factura->numero()}."
            : 'Venta registrada sin factura: no hay un CAI vigente con correlativos disponibles.';

        return redirect()->route('ventas.show', $venta->id)->with('status', $mensaje);
    }

    public function show(PedidoService $pedidos, int $venta): View
    {
        $venta = Venta::with([
            ...VentaService::RELACIONES, 'pedidos.estado', 'pedidos.cliente.persona', 'pedidos.cliente.empresa', 'pedidos.direccion',
            'pedidos.detalles.producto.unidadMedida',
        ])->findOrFail($venta);

        return view('ventas.show', [
            'venta' => $venta,
            'porEntregar' => $venta->estaPagada() && $pedidos->pendientes($venta)->max() > 0,
        ]);
    }

    /** Descarga la factura en PDF (dompdf); 404 si la venta no tiene factura. */
    public function facturaPdf(FacturaQuery $facturas, int $venta): Response
    {
        $datos = $facturas->deVenta($venta);

        return Pdf::loadView('pdf.factura', $datos)->setPaper('letter')->download("Factura-{$datos['numero']}.pdf");
    }

    /** Hoja para imprimir o guardar como PDF. */
    public function factura(FacturaQuery $facturas, int $venta): View
    {
        return view('ventas.factura', $facturas->deVenta($venta));
    }

    public function anular(AnularVentaRequest $request, int $venta): RedirectResponse
    {
        $this->servicio->anular($venta, $request->validated('motivo'));

        return redirect()->route('ventas.show', $venta)
            ->with('status', 'Venta anulada. Los productos regresaron al inventario.');
    }

    /** Corregir el cobro o la observación de una venta pagada. */
    public function edit(int $venta): View|RedirectResponse
    {
        $venta = Venta::with(['estado', 'factura.cai'])->findOrFail($venta);

        if (! $venta->estaPagada()) {
            return redirect()->route('ventas.show', $venta->id)
                ->withErrors(['venta' => 'Solo se puede editar una venta pagada.']);
        }

        return view('ventas.edit', [
            'venta' => $venta,
            'metodos' => MetodoPago::orderBy('id')->get(['id', 'nombre']),
        ]);
    }

    public function update(UpdateVentaRequest $request, int $venta): RedirectResponse
    {
        $this->servicio->actualizar($venta, $request->validated());

        return redirect()->route('ventas.show', $venta)->with('status', 'Venta actualizada.');
    }

    public function destroy(int $venta): RedirectResponse
    {
        $this->servicio->eliminar($venta);

        return redirect()->route('ventas.index')->with('status', 'Venta enviada a la papelera.');
    }

    public function restore(int $venta): RedirectResponse
    {
        $this->servicio->restaurar($venta);

        return redirect()->route('ventas.show', $venta)->with('status', 'Venta restaurada correctamente.');
    }
}
