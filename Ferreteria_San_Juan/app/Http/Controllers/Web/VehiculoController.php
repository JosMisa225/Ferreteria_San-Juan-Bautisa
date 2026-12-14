<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vehiculo\IndexVehiculoRequest;
use App\Http\Requests\Vehiculo\StoreVehiculoRequest;
use App\Http\Requests\Vehiculo\UpdateVehiculoRequest;
use App\Models\Vehiculo;
use App\Queries\VehiculoQuery;
use App\Services\VehiculoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de vehículos de reparto.
 */
class VehiculoController extends Controller
{
    public function __construct(
        private VehiculoQuery $consulta,
        private VehiculoService $servicio,
    ) {}

    public function index(IndexVehiculoRequest $request): View
    {
        $filtros = $request->filtros();
        $vehiculos = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('vehiculos._tabla', compact('vehiculos', 'filtros'));
        }

        return view('vehiculos.index', [
            'vehiculos' => $vehiculos,
            'filtros' => $filtros,
            'tipos' => $this->consulta->tipos(),
            'marcas' => $this->consulta->marcas(),
        ]);
    }

    public function create(): View
    {
        return view('vehiculos.create', ['vehiculo' => new Vehiculo] + $this->catalogos());
    }

    public function store(StoreVehiculoRequest $request): RedirectResponse
    {
        $vehiculo = $this->servicio->crear($request->validated());

        return redirect()->route('vehiculos.show', $vehiculo->id)->with('status', 'Vehículo registrado.');
    }

    public function show(int $vehiculo): View
    {
        // Para la ficha: sus 5 rutas más recientes con estado y cuántas lleva (solo lectura).
        $vehiculo = Vehiculo::with([...VehiculoService::RELACIONES, 'rutas' => fn ($rutas) => $rutas->with('estado')->latest('fecha')->latest('id')->limit(5)])
            ->withCount('rutas')
            ->findOrFail($vehiculo);

        return view('vehiculos.show', ['vehiculo' => $vehiculo]);
    }

    public function edit(int $vehiculo): View
    {
        return view('vehiculos.edit', [
            'vehiculo' => Vehiculo::with(VehiculoService::RELACIONES)->findOrFail($vehiculo),
        ] + $this->catalogos());
    }

    public function update(UpdateVehiculoRequest $request, int $vehiculo): RedirectResponse
    {
        $this->servicio->actualizar($vehiculo, $request->validated());

        return redirect()->route('vehiculos.show', $vehiculo)->with('status', 'Vehículo actualizado.');
    }

    public function destroy(int $vehiculo): RedirectResponse
    {
        $this->servicio->eliminar($vehiculo);

        return redirect()->route('vehiculos.index')->with('status', 'Vehículo enviado a la papelera.');
    }

    public function restore(int $vehiculo): RedirectResponse
    {
        $this->servicio->restaurar($vehiculo);

        return redirect()->route('vehiculos.show', $vehiculo)->with('status', 'Vehículo restaurado.');
    }

    /** @return array<string, mixed> */
    private function catalogos(): array
    {
        return [
            'tipos' => $this->consulta->tipos(),
            'marcas' => $this->consulta->marcas(),
            'modelos' => $this->consulta->modelos(),
        ];
    }
}
