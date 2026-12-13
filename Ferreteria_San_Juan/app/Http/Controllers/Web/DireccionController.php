<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Direccion\IndexDireccionRequest;
use App\Http\Requests\Direccion\StoreDireccionRequest;
use App\Http\Requests\Direccion\UpdateDireccionRequest;
use App\Http\Resources\DireccionResource;
use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Queries\DireccionQuery;
use App\Services\DireccionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de direcciones de clientes. Desde el detalle de un
 * cliente se llega con ?cliente_id=… y al guardar se vuelve a ese cliente.
 */
class DireccionController extends Controller
{
    public function __construct(
        private DireccionQuery $consulta,
        private DireccionService $servicio,
    ) {}

    public function index(IndexDireccionRequest $request): View
    {
        $filtros = $request->filtros();
        $direcciones = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('direcciones._tabla', compact('direcciones', 'filtros'));
        }

        return view('direcciones.index', [
            'direcciones' => $direcciones,
            'filtros' => $filtros,
            'ciudades' => $this->consulta->ciudades(),
            'cliente' => ! empty($filtros['cliente_id']) ? Cliente::withTrashed()->with(['persona', 'empresa'])->find($filtros['cliente_id']) : null,
        ]);
    }

    public function create(Request $request): View
    {
        return view('direcciones.create', [
            'direccion' => new DireccionCliente,
            'clienteId' => $request->integer('cliente_id') ?: null,
            'ciudades' => $this->consulta->ciudades(),
        ]);
    }

    /** Con Accept: application/json (diálogo «Nueva dirección» del pedido) responde la dirección creada. */
    public function store(StoreDireccionRequest $request): RedirectResponse|JsonResponse
    {
        $direccion = $this->servicio->crear($request->validated());

        if ($request->expectsJson()) {
            return (new DireccionResource($direccion))->response()->setStatusCode(201);
        }

        return redirect()->route('clientes.show', $direccion->cliente_id)->with('status', 'Dirección agregada.');
    }

    public function show(int $direccion): View
    {
        return view('direcciones.show', ['direccion' => DireccionCliente::with(DireccionService::RELACIONES)->findOrFail($direccion)]);
    }

    public function edit(int $direccion): View
    {
        return view('direcciones.edit', [
            'direccion' => DireccionCliente::with(DireccionService::RELACIONES)->findOrFail($direccion),
            'ciudades' => $this->consulta->ciudades(),
        ]);
    }

    public function update(UpdateDireccionRequest $request, int $direccion): RedirectResponse
    {
        $direccion = $this->servicio->actualizar($direccion, $request->validated());

        return redirect()->route('clientes.show', $direccion->cliente_id)->with('status', 'Dirección actualizada.');
    }

    public function destroy(Request $request, int $direccion): RedirectResponse
    {
        $clienteId = DireccionCliente::findOrFail($direccion)->cliente_id;
        $this->servicio->eliminar($direccion);

        // Si se eliminó desde el detalle del cliente, se vuelve ahí.
        return ($request->input('volver') === 'cliente'
            ? redirect()->route('clientes.show', $clienteId)
            : redirect()->route('direcciones.index'))->with('status', 'Dirección enviada a la papelera.');
    }

    public function restore(int $direccion): RedirectResponse
    {
        $direccion = $this->servicio->restaurar($direccion);

        return redirect()->route('clientes.show', $direccion->cliente_id)->with('status', 'Dirección restaurada.');
    }
}
