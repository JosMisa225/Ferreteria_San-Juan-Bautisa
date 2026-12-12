<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Proveedor\IndexProveedorRequest;
use App\Http\Requests\Proveedor\StoreContactoRequest;
use App\Http\Requests\Proveedor\StoreProveedorRequest;
use App\Http\Requests\Proveedor\UpdateProveedorRequest;
use App\Models\CargoContacto;
use App\Models\Proveedor;
use App\Queries\ProveedorQuery;
use App\Services\ProveedorService;
use Illuminate\Http\RedirectResponse;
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

        return view('proveedores.index', compact('proveedores', 'filtros'));
    }

    public function create(): View
    {
        return view('proveedores.create', ['proveedor' => new Proveedor]);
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
            'cargos' => CargoContacto::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function edit(int $proveedor): View
    {
        return view('proveedores.edit', ['proveedor' => Proveedor::with('empresa.telefonos')->findOrFail($proveedor)]);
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

    public function agregarContacto(StoreContactoRequest $request, int $proveedor): RedirectResponse
    {
        $contacto = $this->servicio->agregarContacto($proveedor, $request->validated());

        return redirect()->route('proveedores.show', $proveedor)
            ->with('status', "Contacto {$contacto->persona->nombreCompleto()} agregado.");
    }

    public function quitarContacto(int $proveedor, int $contacto): RedirectResponse
    {
        $this->servicio->quitarContacto($proveedor, $contacto);

        return redirect()->route('proveedores.show', $proveedor)->with('status', 'Contacto quitado.');
    }
}
