<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Proveedor\IndexProveedorRequest;
use App\Http\Requests\Proveedor\StoreProveedorRequest;
use App\Http\Requests\Proveedor\UpdateProveedorRequest;
use App\Models\Categoria;
use App\Models\Proveedor;
use App\Queries\ProveedorQuery;
use App\Services\ClienteService;
use App\Services\ProveedorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de proveedores. Misma consulta y servicio que la API.
 */
class ProveedorController extends Controller
{
    public function __construct(
        private ProveedorQuery $consulta,
        private ProveedorService $servicio,
    ) {}

    public function index(IndexProveedorRequest $request): View
    {
        $filtros = $request->filtros();
        $proveedores = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('proveedores._tabla', compact('proveedores', 'filtros'));
        }

        return view('proveedores.index', compact('proveedores', 'filtros') + ['categorias' => $this->categorias()]);
    }

    public function create(): View
    {
        return view('proveedores.create', ['proveedor' => new Proveedor, 'categorias' => $this->categorias()]);
    }

    public function store(StoreProveedorRequest $request): RedirectResponse
    {
        $proveedor = $this->servicio->crear($request->validated());
        $mensaje = $proveedor->empresa->cliente
            ? 'Proveedor registrado. La empresa ya era cliente: se reutilizaron sus datos.'
            : 'Proveedor registrado correctamente.';

        return redirect()->route('proveedores.show', $proveedor->id)->with('status', $mensaje);
    }

    public function show(int $proveedor): View
    {
        return view('proveedores.show', [
            'proveedor' => Proveedor::with(ProveedorService::RELACIONES)->findOrFail($proveedor),
        ]);
    }

    /** Registra la empresa del proveedor también como cliente y abre su ficha de cliente. */
    public function hacerCliente(int $proveedor, ClienteService $clientes): RedirectResponse
    {
        $empresa = Proveedor::findOrFail($proveedor)->empresa;
        [$cliente, $resultado] = $clientes->registrarExistente($empresa);

        return redirect()->route('clientes.show', $cliente->id)
            ->with('status', $this->avisoCliente("«{$empresa->razon_social}»", $resultado));
    }

    private function avisoCliente(string $nombre, string $resultado): string
    {
        return match ($resultado) {
            'nuevo' => "{$nombre} ahora también es cliente.",
            'restaurado' => "{$nombre} ya había sido cliente: se restauró de la papelera.",
            default => "{$nombre} ya era cliente.",
        };
    }

    public function edit(int $proveedor): View
    {
        return view('proveedores.edit', [
            'proveedor' => Proveedor::with(['empresa.telefonos', 'categorias'])->findOrFail($proveedor),
            'categorias' => $this->categorias(),
        ]);
    }

    public function update(UpdateProveedorRequest $request, int $proveedor): RedirectResponse
    {
        $this->servicio->actualizar($proveedor, $request->validated());

        return redirect()->route('proveedores.show', $proveedor)->with('status', 'Proveedor actualizado correctamente.');
    }

    public function destroy(int $proveedor): RedirectResponse
    {
        $this->servicio->eliminar($proveedor);

        return redirect()->route('proveedores.index')->with('status', 'Proveedor enviado a la papelera.');
    }

    public function restore(int $proveedor): RedirectResponse
    {
        $this->servicio->restaurar($proveedor);

        return redirect()->route('proveedores.show', $proveedor)->with('status', 'Proveedor restaurado correctamente.');
    }

    /** @return Collection<int, Categoria> */
    private function categorias()
    {
        return Categoria::orderBy('nombre')->get(['id', 'nombre']);
    }
}
