<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empleado\IndexEmpleadoRequest;
use App\Http\Requests\Empleado\StoreEmpleadoRequest;
use App\Http\Requests\Empleado\UpdateEmpleadoRequest;
use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\Rol;
use App\Queries\EmpleadoQuery;
use App\Services\EmpleadoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de empleados. Solo para el rol Administrador
 * (ver config/permisos.php). Misma lógica que la API.
 */
class EmpleadoController extends Controller
{
    public function __construct(
        private EmpleadoQuery $consulta,
        private EmpleadoService $servicio,
    ) {}

    public function index(IndexEmpleadoRequest $request): View
    {
        $filtros = $request->filtros();
        $empleados = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('empleados._tabla', compact('empleados', 'filtros'));
        }

        // El rol solo sirve para filtrar: al crear o editar sale del cargo.
        return view('empleados.index', ['empleados' => $empleados, 'filtros' => $filtros, 'roles' => Rol::orderBy('nombre')->get(['id', 'nombre'])]
            + $this->catalogos());
    }

    public function create(): View
    {
        return view('empleados.create', ['empleado' => new Empleado] + $this->catalogos());
    }

    public function store(StoreEmpleadoRequest $request): RedirectResponse
    {
        $empleado = $this->servicio->crear($request->validated());

        return redirect()->route('empleados.show', $empleado->id)->with('status', $empleado->usuario
            ? "Empleado registrado con la cuenta «{$empleado->usuario->name}»."
            : 'Empleado registrado sin cuenta de acceso.');
    }

    public function show(int $empleado): View
    {
        // Conteos de su actividad registrada para la franja de la ficha (solo lectura).
        $empleado = Empleado::with(EmpleadoService::RELACIONES)
            ->withCount(['ventas', 'cotizaciones', 'compras', 'participacionesRuta'])
            ->findOrFail($empleado);

        return view('empleados.show', ['empleado' => $empleado]);
    }

    public function edit(int $empleado): View
    {
        return view('empleados.edit', ['empleado' => Empleado::with(EmpleadoService::RELACIONES)->findOrFail($empleado)] + $this->catalogos());
    }

    public function update(UpdateEmpleadoRequest $request, int $empleado): RedirectResponse
    {
        $this->servicio->actualizar($empleado, $request->validated());

        return redirect()->route('empleados.show', $empleado)->with('status', 'Empleado actualizado correctamente.');
    }

    public function destroy(int $empleado): RedirectResponse
    {
        $this->servicio->eliminar($empleado);

        return redirect()->route('empleados.index')
            ->with('status', 'Empleado enviado a la papelera. Su cuenta ya no tiene acceso.');
    }

    public function restore(int $empleado): RedirectResponse
    {
        $this->servicio->restaurar($empleado);

        return redirect()->route('empleados.show', $empleado)->with('status', 'Empleado restaurado. Su cuenta vuelve a tener acceso.');
    }

    /** @return array<string, mixed> */
    private function catalogos(): array
    {
        return [
            'cargos' => Cargo::orderBy('nombre')->get(['id', 'nombre']),
        ];
    }
}
