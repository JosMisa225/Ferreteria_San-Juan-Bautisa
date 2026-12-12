<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cotizacion\IndexCotizacionRequest;
use App\Http\Requests\Cotizacion\StoreCotizacionRequest;
use App\Http\Requests\Cotizacion\UpdateCotizacionRequest;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\EstadoCotizacion;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Queries\CotizacionQuery;
use App\Services\CotizacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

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

        return view('cotizaciones.create', ['cotizacion' => $cotizacion] + $this->opciones());
    }

    public function store(StoreCotizacionRequest $request): RedirectResponse
    {
        $cotizacion = $this->servicio->crear($request->validated());

        return redirect()->route('cotizaciones.show', $cotizacion->id)
            ->with('status', "Cotización {$cotizacion->codigo} creada correctamente.");
    }

    public function show(int $cotizacion): View
    {
        return view('cotizaciones.show', [
            'cotizacion' => Cotizacion::with(['cliente.persona', 'cliente.empresa', 'empleado.persona', 'estado', 'detalles.producto.unidadMedida', 'venta'])
                ->findOrFail($cotizacion),
            'metodos' => MetodoPago::orderBy('id')->get(['id', 'nombre']),
        ]);
    }

    public function edit(int $cotizacion): View|RedirectResponse
    {
        $cotizacion = Cotizacion::with(['estado', 'detalles'])->findOrFail($cotizacion);

        if (! $cotizacion->esPendiente()) {
            return redirect()->route('cotizaciones.show', $cotizacion->id)
                ->withErrors(['cotizacion' => 'Solo se pueden editar cotizaciones en estado Pendiente.']);
        }

        return view('cotizaciones.edit', [
            'cotizacion' => $cotizacion,
            'estados' => EstadoCotizacion::where('nombre', '!=', Cotizacion::CONVERTIDA)->orderBy('id')->get(['id', 'nombre']),
        ] + $this->opciones());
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

    /**
     * Clientes y productos activos para los selectores del formulario.
     *
     * @return array<string, Collection>
     */
    private function opciones(): array
    {
        return [
            'clientes' => Cliente::with(['persona', 'empresa'])->orderBy('id')->get(),
            'productos' => Producto::with('unidadMedida')->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'precio_venta', 'unidad_medida_id']),
        ];
    }
}
