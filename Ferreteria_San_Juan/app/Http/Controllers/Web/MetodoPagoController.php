<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\MetodoPago\IndexMetodoPagoRequest;
use App\Http\Requests\MetodoPago\StoreMetodoPagoRequest;
use App\Http\Requests\MetodoPago\UpdateMetodoPagoRequest;
use App\Models\MetodoPago;
use App\Models\Venta;
use App\Queries\MetodoPagoQuery;
use App\Services\MetodoPagoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de métodos de pago. Misma consulta y servicio que la API.
 */
class MetodoPagoController extends Controller
{
    public function __construct(
        private MetodoPagoQuery $consulta,
        private MetodoPagoService $servicio,
    ) {}

    public function index(IndexMetodoPagoRequest $request): View
    {
        $filtros = $request->filtros();
        $metodos = $this->consulta->paginar($filtros);

        return view($request->ajax() ? 'metodos-pago._tabla' : 'metodos-pago.index', compact('metodos', 'filtros'));
    }

    public function create(): View
    {
        return view('metodos-pago.create', ['metodo' => new MetodoPago]);
    }

    public function store(StoreMetodoPagoRequest $request): RedirectResponse
    {
        $metodo = $this->servicio->crear($request->validated());

        return redirect()->route('metodos-pago.show', $metodo->id)->with('status', 'Método de pago registrado correctamente.');
    }

    public function show(int $metodo): View
    {
        $metodo = MetodoPago::withCount(MetodoPagoService::CONTEOS)->findOrFail($metodo);

        return view('metodos-pago.show', [
            'metodo' => $metodo,
            'cobrado' => (float) $metodo->ventas()->whereHas('estado', fn ($e) => $e->where('nombre', Venta::PAGADA))->sum('total'),
            'ultimas' => $metodo->ventas()->with(['factura.cai', 'estado'])->latest('fecha')->limit(10)->get(),
        ]);
    }

    public function edit(int $metodo): View
    {
        return view('metodos-pago.edit', ['metodo' => MetodoPago::findOrFail($metodo)]);
    }

    public function update(UpdateMetodoPagoRequest $request, int $metodo): RedirectResponse
    {
        $this->servicio->actualizar($metodo, $request->validated());

        return redirect()->route('metodos-pago.show', $metodo)->with('status', 'Método de pago actualizado correctamente.');
    }

    public function destroy(int $metodo): RedirectResponse
    {
        $this->servicio->eliminar($metodo);

        return redirect()->route('metodos-pago.index')->with('status', 'Método de pago enviado a la papelera: ya no aparece al cobrar.');
    }

    public function restore(int $metodo): RedirectResponse
    {
        $this->servicio->restaurar($metodo);

        return redirect()->route('metodos-pago.show', $metodo)->with('status', 'Método de pago restaurado: vuelve a aparecer al cobrar.');
    }
}
