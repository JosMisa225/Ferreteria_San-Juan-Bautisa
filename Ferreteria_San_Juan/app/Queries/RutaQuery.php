<?php

namespace App\Queries;

use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\EstadoRuta;
use App\Models\Pedido;
use App\Models\Ruta;
use App\Models\Vehiculo;
use App\Services\RutaService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Consulta compartida del listado de rutas (SSR y API).
 */
class RutaQuery
{
    public const POR_PAGINA = 15;

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function paginar(array $filtros): LengthAwarePaginator
    {
        $consulta = Ruta::query()->with(RutaService::RELACIONES);

        if (($filtros['ver'] ?? 'activos') === 'eliminados') {
            $consulta->onlyTrashed();
        }

        // Cada palabra debe coincidir con el código, la observación, la placa o alguien del personal.
        foreach (preg_split('/\s+/', trim($filtros['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $texto = '%'.$palabra.'%';
            $consulta->where(fn ($q) => $q->where('codigo', 'like', $texto)
                ->orWhere('observacion', 'like', $texto)
                ->orWhereHas('vehiculo', fn ($v) => $v->withTrashed()->where('placa', 'like', $texto))
                ->orWhereHas('personal.empleado.persona', fn ($p) => $p->withTrashed()
                    ->where(fn ($p) => $p->where('primer_nombre', 'like', $texto)->orWhere('segundo_nombre', 'like', $texto)->orWhere('primer_apellido', 'like', $texto)->orWhere('segundo_apellido', 'like', $texto))));
        }

        foreach (['estado_ruta_id', 'vehiculo_id'] as $campo) {
            if (! empty($filtros[$campo])) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }
        if (! empty($filtros['fecha_desde'])) {
            $consulta->whereDate('fecha', '>=', $filtros['fecha_desde']);
        }
        if (! empty($filtros['fecha_hasta'])) {
            $consulta->whereDate('fecha', '<=', $filtros['fecha_hasta']);
        }

        return $consulta
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate((int) ($filtros['per_page'] ?? self::POR_PAGINA))
            ->appends($filtros);
    }

    /** Lo que necesita cada entrega para marcarla desde el teléfono (cliente, teléfonos, dirección, cobro). */
    public const RELACIONES_ENTREGA = [
        'entregas.resultado', 'entregas.pedido.estado', 'entregas.pedido.tipoEntrega', 'entregas.pedido.metodoPago',
        'entregas.pedido.detalles', 'entregas.pedido.direccion',
        'entregas.pedido.cliente.persona.telefonos', 'entregas.pedido.cliente.empresa.telefonos',
    ];

    public function estados(): Collection
    {
        return EstadoRuta::orderBy('id')->get();
    }

    /** Vehículos con alguna ruta (también en la papelera), para el filtro. */
    public function vehiculosConRutas(): Collection
    {
        return Vehiculo::withTrashed()->with('modelo.marca')
            ->whereHas('rutas', fn ($r) => $r->withTrashed())->orderBy('placa')->get();
    }

    /** IDs de los cargos que pueden ir como conductor o como repartidor (config/ferreteria.php). */
    public function cargos(string $rol): Collection
    {
        return Cargo::whereIn('nombre', config("ferreteria.rutas.cargos_$rol", []))->pluck('id');
    }

    /**
     * Qué vehículos, conductores y repartidores están libres en una fecha. Un
     * vehículo o empleado está ocupado si ya va en otra ruta programada o en
     * curso ese día; $rutaId es la ruta que se edita (no se cuenta a sí misma).
     *
     * @return array{vehiculos: Collection, conductores: Collection, repartidores: Collection}
     */
    public function disponibilidad(?string $fecha, ?int $rutaId = null): array
    {
        $rutas = $fecha === null ? collect() : Ruta::abiertas()->with('personal')
            ->whereDate('fecha', $fecha)
            ->when($rutaId, fn ($q) => $q->whereKeyNot($rutaId))
            ->orderBy('id')->get();
        $vehiculoOcupado = $rutas->mapWithKeys(fn ($r) => [$r->vehiculo_id => $r->codigo]);
        $empleadoOcupado = [];
        foreach ($rutas as $r) {
            foreach ($r->personal as $p) {
                $empleadoOcupado[$p->empleado_id] ??= $r->codigo;
            }
        }

        $empleados = fn (string $rol) => Empleado::with(['persona', 'cargo'])->whereIn('cargo_id', $this->cargos($rol))->get()
            ->sortBy(fn ($e) => $e->persona?->nombreCompleto())->values()
            ->map(fn ($e) => [
                'id' => $e->id,
                'texto' => $e->persona?->nombreCompleto() ?? '',
                'detalle' => $e->cargo?->nombre,
                'ocupado' => $empleadoOcupado[$e->id] ?? null,
            ]);

        return [
            'vehiculos' => Vehiculo::with(['modelo.marca', 'modelo.tipo'])->orderBy('placa')->get()->map(fn ($v) => [
                'id' => $v->id,
                'texto' => $v->descripcion(),
                'detalle' => $v->tipoNombre(),
                'ocupado' => $vehiculoOcupado[$v->id] ?? null,
            ]),
            'conductores' => $empleados('conductor'),
            'repartidores' => $empleados('repartidor'),
        ];
    }

    /**
     * Pedidos que se pueden agregar a la ruta: a domicilio, que no han salido (Recibido, Preparando o No
     * recibido) y que no van ya en otra ruta abierta; más los que esta ruta ya lleva. «grupo» es la ciudad
     * comparable: una ruta va a una sola ciudad (resources/js/seleccion-lista.js deshabilita las demás).
     *
     * @return Collection<int, array{id:int, texto:string, detalle:string, grupo:string, ciudad:string}>
     */
    public function pedidosDisponibles(?int $rutaId = null): Collection
    {
        return Pedido::with(['cliente.persona', 'cliente.empresa', 'direccion', 'estado'])
            ->whereHas('tipoEntrega', fn ($t) => $t->where('nombre', Pedido::DOMICILIO))
            ->whereHas('estado', fn ($e) => $e->whereIn('nombre', [Pedido::RECIBIDO, Pedido::PREPARANDO, Pedido::NO_RECIBIDO]))
            ->whereDoesntHave('entregas', fn ($e) => $e->pendientes()
                ->when($rutaId, fn ($q) => $q->where('ruta_id', '!=', $rutaId)))
            ->orderBy('id')->get()
            ->map(fn (Pedido $p) => [
                'id' => $p->id,
                'texto' => $p->codigo.' · '.($p->cliente?->nombreMostrar() ?? 'Sin cliente'),
                'detalle' => ($p->direccion?->ciudad ?? 'Sin dirección').' · '.$p->estado?->nombre,
                'grupo' => $p->direccion?->ciudadComparable() ?? '',
                'ciudad' => $p->direccion?->ciudad ?? '',
            ]);
    }

    /**
     * Por qué no se puede programar una ruta en esa fecha, o null si se puede:
     * hace falta al menos un conductor y un repartidor que no vayan en otra ruta.
     *
     * @param  array{conductores: Collection, repartidores: Collection}|null  $disponibilidad
     */
    public function faltaPersonal(string $fecha, ?array $disponibilidad = null): ?string
    {
        $disponibilidad ??= $this->disponibilidad($fecha);
        $libres = fn (string $lista) => $disponibilidad[$lista]->whereNull('ocupado')->count();

        return match (true) {
            $libres('conductores') === 0 => 'No hay conductores disponibles: sin conductor no se puede programar el viaje.',
            $libres('repartidores') === 0 => 'No hay repartidores disponibles: el conductor no puede salir solo.',
            default => null,
        };
    }
}
