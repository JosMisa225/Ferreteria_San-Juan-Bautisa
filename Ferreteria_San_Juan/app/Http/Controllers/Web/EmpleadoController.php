<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empleado\IndexEmpleadoRequest;
use App\Http\Requests\Empleado\StoreEmpleadoRequest;
use App\Http\Requests\Empleado\UpdateEmpleadoRequest;
use App\Models\Cargo;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Rol;
use App\Queries\EmpleadoQuery;
use App\Services\ClienteService;
use App\Services\EmpleadoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    /** ?cliente=ID: contratar a un cliente (persona natural) con sus datos ya registrados. */
    public function create(Request $request): View
    {
        $empleado = new Empleado;
        $persona = filter_var($request->query('cliente'), FILTER_VALIDATE_INT)
            ? Cliente::with('persona')->find($request->query('cliente'))?->persona
            : null;
        if ($persona && ! $persona->empleado()->withTrashed()->exists()) {
            $empleado->setRelation('persona', $persona);
        } else {
            $persona = null;
        }

        return view('empleados.create', ['empleado' => $empleado, 'desdeCliente' => $persona] + $this->catalogos());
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

    /** Registra a la persona del empleado también como cliente y abre su ficha de cliente. */
    public function hacerCliente(int $empleado, ClienteService $clientes): RedirectResponse
    {
        $persona = Empleado::findOrFail($empleado)->persona;
        [$cliente, $resultado] = $clientes->registrarExistente($persona);

        return redirect()->route('clientes.show', $cliente->id)
            ->with('status', $this->avisoCliente($persona->nombreCompleto(), $resultado));
    }

    private function avisoCliente(string $nombre, string $resultado): string
    {
        return match ($resultado) {
            'nuevo' => "{$nombre} ahora también es cliente.",
            'restaurado' => "{$nombre} ya había sido cliente: se restauró de la papelera.",
            default => "{$nombre} ya era cliente.",
        };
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
