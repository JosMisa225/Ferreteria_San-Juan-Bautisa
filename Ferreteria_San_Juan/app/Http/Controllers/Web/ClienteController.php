<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cliente\IndexClienteRequest;
use App\Http\Requests\Cliente\StoreClienteRequest;
use App\Http\Requests\Cliente\UpdateClienteRequest;
use App\Models\Cliente;
use App\Queries\ClienteQuery;
use App\Services\ClienteService;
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

        return view($request->ajax() ? 'clientes._tabla' : 'clientes.index', compact('clientes', 'filtros'));
    }

    public function create(): View
    {
        return view('clientes.create', ['cliente' => new Cliente]);
    }

    public function store(StoreClienteRequest $request): RedirectResponse
    {
        $cliente = $this->servicio->crear($request->validated());

        return redirect()->route('clientes.show', $cliente->id)
            ->with('status', 'Cliente creado correctamente.');
    }

    public function show(int $cliente): View
    {
        return view('clientes.show', [
            'cliente' => Cliente::with(['persona', 'empresa', 'direcciones'])->findOrFail($cliente),
        ]);
    }

    public function edit(int $cliente): View
    {
        return view('clientes.edit', ['cliente' => Cliente::with(['persona', 'empresa'])->findOrFail($cliente)]);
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
