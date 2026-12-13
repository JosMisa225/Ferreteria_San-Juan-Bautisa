<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cliente\IndexClienteRequest;
use App\Http\Requests\Cliente\StoreClienteRequest;
use App\Http\Requests\Cliente\UpdateClienteRequest;
use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use App\Queries\ClienteQuery;
use App\Services\ClienteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de clientes. Misma consulta y servicio que la API.
 */
class ClienteController extends Controller
{
    public function __construct(
        private ClienteQuery $consulta,
        private ClienteService $servicio,
    ) {}

    public function index(IndexClienteRequest $request): View
    {
        $filtros = $request->filtros();
        $clientes = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('clientes._tabla', compact('clientes', 'filtros'));
        }

        return view('clientes.index', compact('clientes', 'filtros') + ['indicadores' => $this->consulta->indicadores()]);
    }

    public function create(): View
    {
        return view('clientes.create', ['cliente' => new Cliente]);
    }

    /** Con Accept: application/json (diálogo «Nuevo cliente» de otros formularios) responde el cliente creado. */
    public function store(StoreClienteRequest $request): RedirectResponse|JsonResponse
    {
        $cliente = $this->servicio->crear($request->validated());

        if ($request->expectsJson()) {
            return (new ClienteResource($cliente))->response()->setStatusCode(201);
        }

        return redirect()->route('clientes.show', $cliente->id)
            ->with('status', 'Cliente creado correctamente.');
    }

    public function show(int $cliente): View
    {
        $cliente = Cliente::with(ClienteService::RELACIONES)->findOrFail($cliente);

        return view('clientes.show', [
            'cliente' => $cliente,
            // Papelera de direcciones: ya no hay listado propio, se restauran aquí.
            'direccionesEliminadas' => $cliente->direcciones()->onlyTrashed()->latest('deleted_at')->get(),
        ]);
    }

    public function edit(int $cliente): View
    {
        return view('clientes.edit', ['cliente' => Cliente::with(ClienteService::RELACIONES)->findOrFail($cliente)]);
    }

    public function update(UpdateClienteRequest $request, int $cliente): RedirectResponse
    {
        $this->servicio->actualizar($cliente, $request->validated());

        return redirect()->route('clientes.show', $cliente)
            ->with('status', 'Cliente actualizado correctamente.');
    }

    public function destroy(int $cliente): RedirectResponse
    {
        $this->servicio->eliminar($cliente);

        return redirect()->route('clientes.index')
            ->with('status', 'Cliente enviado a la papelera.');
    }

    public function restore(int $cliente): RedirectResponse
    {
        $this->servicio->restaurar($cliente);

        return redirect()->route('clientes.show', $cliente)
            ->with('status', 'Cliente restaurado correctamente.');
    }
}
