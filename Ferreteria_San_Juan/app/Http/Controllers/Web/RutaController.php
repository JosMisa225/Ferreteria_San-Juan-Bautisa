<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ruta\DisponibilidadRutaRequest;
use App\Http\Requests\Ruta\IndexRutaRequest;
use App\Http\Requests\Ruta\StoreRutaRequest;
use App\Http\Requests\Ruta\UpdateRutaRequest;
use App\Models\Ruta;
use App\Queries\RutaQuery;
use App\Services\RutaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de rutas de reparto.
 */
class RutaController extends Controller
{
    public function __construct(
        private RutaQuery $consulta,
        private RutaService $servicio,
    ) {}

    public function index(IndexRutaRequest $request): View
    {
        // El repartidor marca entregas desde el teléfono: ve sus rutas por etapa, no la tabla.
        if ($request->user()->esRepartidor() && ! $request->ajax()) {
            return view('rutas.mis-rutas', $this->consulta->delRepartidor());
        }

        $filtros = $request->filtros();
        $rutas = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('rutas._tabla', compact('rutas', 'filtros'));
        }

        return view('rutas.index', [
            'rutas' => $rutas,
            'filtros' => $filtros,
            'estados' => $this->consulta->estados(),
            'vehiculos' => $this->consulta->vehiculosConRutas(),
            'personal' => $personal = $this->consulta->disponibilidad(today()->toDateString()),
            'faltaPersonal' => $this->consulta->faltaPersonal(today()->toDateString(), $personal),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if ($falta = $this->consulta->faltaPersonal(today()->toDateString())) {
            return redirect()->route('rutas.index')->withErrors(['ruta' => $falta]);
        }

        return view('rutas.create', ['ruta' => new Ruta(['fecha' => today()])]);
    }

    /** JSON para el formulario: qué vehículos y empleados están libres en la fecha elegida. */
    public function disponibilidad(DisponibilidadRutaRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->consulta->disponibilidad($request->fecha(), $request->rutaId())]);
    }

    public function store(StoreRutaRequest $request): RedirectResponse
    {
        $ruta = $this->servicio->crear($request->validated());

        return $this->alDetalle($ruta->id, 'Ruta programada.');
    }

    public function show(int $ruta): View
    {
        return view('rutas.show', ['ruta' => Ruta::with([
            ...RutaService::RELACIONES, 'personal.empleado.cargo', ...RutaQuery::RELACIONES_ENTREGA,
        ])->findOrFail($ruta)]);
    }

    public function edit(int $ruta): View|RedirectResponse
    {
        $ruta = Ruta::with(RutaService::RELACIONES)->findOrFail($ruta);
        if (! $ruta->tieneEstado(Ruta::PROGRAMADA)) {
            return redirect()->route('rutas.show', $ruta->id)->withErrors(['ruta' => 'Solo se pueden editar rutas programadas.']);
        }

        return view('rutas.edit', ['ruta' => $ruta]);
    }

    public function update(UpdateRutaRequest $request, int $ruta): RedirectResponse
    {
        $this->servicio->actualizar($ruta, $request->validated());

        return $this->alDetalle($ruta, 'Ruta actualizada.');
    }

    public function iniciar(int $ruta): RedirectResponse
    {
        $this->servicio->iniciar($ruta);

        return $this->alDetalle($ruta, 'Ruta iniciada: se registró la hora de salida.');
    }

    public function finalizar(int $ruta): RedirectResponse
    {
        $this->servicio->finalizar($ruta);

        return $this->alDetalle($ruta, 'Ruta finalizada: se registró la hora de regreso.');
    }

    public function cancelar(int $ruta): RedirectResponse
    {
        $this->servicio->cancelar($ruta);

        return $this->alDetalle($ruta, 'Ruta cancelada.');
    }

    public function destroy(int $ruta): RedirectResponse
    {
        $this->servicio->eliminar($ruta);

        return redirect()->route('rutas.index')->with('status', 'Ruta enviada a la papelera.');
    }

    public function restore(int $ruta): RedirectResponse
    {
        $this->servicio->restaurar($ruta);

        return $this->alDetalle($ruta, 'Ruta restaurada.');
    }

    private function alDetalle(int $id, string $mensaje): RedirectResponse
    {
        return redirect()->route('rutas.show', $id)->with('status', $mensaje);
    }
}
