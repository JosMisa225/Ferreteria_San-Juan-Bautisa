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
use Illuminate\Support\Collection;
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
            'historial' => $this->historial($cliente),
        ]);
    }

    /**
     * Historial comercial de la ficha: las 5 operaciones más recientes de cada tipo
     * y su total, solo de los módulos que el rol puede ver (null si no puede).
     *
     * @return array<string, array{total: int, recientes: Collection}|null>
     */
    private function historial(Cliente $cliente): array
    {
        $usuario = request()->user();
        $de = fn (string $modulo, $consulta) => $usuario->can('usar', "$modulo.index")
            ? ['total' => (clone $consulta)->count(), 'recientes' => $consulta->limit(5)->get()]
            : null;

        return [
            'ventas' => $de('ventas', $cliente->ventas()->with(['estado', 'factura.cai'])->latest('fecha')->latest('id')),
            'cotizaciones' => $de('cotizaciones', $cliente->cotizaciones()->with('estado')->latest('fecha')->latest('id')),
            'pedidos' => $de('pedidos', $cliente->pedidos()->with(['estado', 'tipoEntrega'])->latest('fecha')->latest('id')),
        ];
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
