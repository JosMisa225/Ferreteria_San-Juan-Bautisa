<?php

namespace App\Services;

use App\Models\Empleado;
use App\Models\EstadoPedido;
use App\Models\EstadoRuta;
use App\Models\Pedido;
use App\Models\RolRuta;
use App\Models\Ruta;
use App\Models\RutaEmpleado;
use App\Models\Vehiculo;
use App\Queries\RutaQuery;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de rutas de reparto (SSR y API). La ruta y su personal se
 * guardan en una sola transacción.
 *
 * Reglas:
 * - Solo se editan rutas programadas.
 * - Un vehículo o empleado no puede estar en dos rutas abiertas (programadas o
 *   en curso) el mismo día, ni en dos rutas en curso a la vez.
 * - Para iniciar debe llevar al menos un pedido, y todos preparados (o no
 *   recibidos en un viaje anterior); al iniciar pasan a «En ruta».
 * - Cuando cada pedido queda Entregado o No recibido, la ruta pasa sola a
 *   «De regreso»; solo entonces el bodeguero la finaliza (el vehículo volvió).
 * - Al cancelar o eliminar la ruta, sus pedidos quedan sin ruta.
 * - La hora de salida y la de regreso las pone el servidor.
 */
class RutaService
{
    public const RELACIONES = ['vehiculo.modelo.marca', 'estado', 'personal.rol', 'personal.empleado.persona'];

    /**
     * @param  array{vehiculo_id:int,fecha:string,observacion?:string|null,conductor_id?:int|null,repartidores?:list<int>}  $datos
     */
    public function crear(array $datos): Ruta
    {
        return DB::transaction(function () use ($datos) {
            $this->exigirDisponibles($datos);
            $ruta = Ruta::create([
                'codigo' => $this->siguienteCodigo(),
                'vehiculo_id' => $datos['vehiculo_id'],
                'estado_ruta_id' => $this->estadoId(Ruta::PROGRAMADA),
                'fecha' => $datos['fecha'],
                'observacion' => $datos['observacion'] ?? null,
            ]);
            $this->sincronizarPersonal($ruta, $this->personal($datos));
            $this->asignarPedidos($ruta, $datos);

            return $ruta->load(self::RELACIONES);
        });
    }

    /**
     * Reemplazo completo, personal incluido. Solo rutas programadas.
     *
     * @param  array{vehiculo_id:int,fecha:string,observacion?:string|null,conductor_id:int,repartidores?:list<int>}  $datos
     */
    public function actualizar(int $id, array $datos): Ruta
    {
        return DB::transaction(function () use ($id, $datos) {
            $ruta = $this->bloquear($id);
            $this->exigirEstado($ruta, 'Solo se pueden editar rutas programadas.', Ruta::PROGRAMADA);
            $this->exigirDisponibles($datos, $ruta->id);

            $ruta->update([
                'vehiculo_id' => $datos['vehiculo_id'],
                'fecha' => $datos['fecha'],
                'observacion' => $datos['observacion'] ?? null,
            ]);
            $this->sincronizarPersonal($ruta, $this->personal($datos));
            $this->asignarPedidos($ruta, $datos);

            return $ruta->load(self::RELACIONES);
        });
    }

    /** Pedidos que lleva la ruta (se agregan desde la ruta). Sin el campo «pedidos», no cambian. */
    private function asignarPedidos(Ruta $ruta, array $datos): void
    {
        if (array_key_exists('pedidos', $datos)) {
            app(PedidoService::class)->asignarPedidosARuta($ruta, $datos['pedidos'] ?? []);
        }
    }

    /** Programada → En curso. Registra la hora de salida. */
    public function iniciar(int $id, ?CarbonInterface $hora = null): Ruta
    {
        $hora ??= now();

        return DB::transaction(function () use ($id, $hora) {
            $ruta = $this->bloquear($id);
            $this->exigirEstado($ruta, 'Solo se puede iniciar una ruta programada.', Ruta::PROGRAMADA);
            if (! $ruta->load('personal.rol')->conductor()) {
                $this->rechazar('Asigne el conductor (editar la ruta) antes de iniciarla.');
            }

            if (! $ruta->fecha->isSameDay($hora)) {
                $this->rechazar('La ruta está programada para el '.$ruta->fecha->format('d/m/Y').'. Cambie la fecha antes de iniciarla.');
            }

            // Se bloquean vehículo y empleados para que dos salidas simultáneas no los compartan.
            $empleados = $ruta->personal()->pluck('empleado_id');
            $vehiculoActivo = Vehiculo::whereKey($ruta->vehiculo_id)->lockForUpdate()->first();
            $activos = Empleado::whereKey($empleados)->orderBy('id')->lockForUpdate()->get();
            if (! $vehiculoActivo || $activos->count() !== $empleados->count()) {
                $this->rechazar('No se puede iniciar: el vehículo o alguien del personal está dado de baja.');
            }

            if (Ruta::enCurso()->where('vehiculo_id', $ruta->vehiculo_id)->exists()) {
                $this->rechazar('No se puede iniciar: el vehículo ya está en otra ruta en curso.');
            }
            $ocupado = RutaEmpleado::with('empleado.persona')->whereIn('empleado_id', $empleados)
                ->whereHas('ruta', fn ($r) => $r->enCurso())->first();
            if ($ocupado) {
                $this->rechazar('No se puede iniciar: '.$ocupado->nombreEmpleado().' ya está en otra ruta en curso.');
            }

            $pedidos = Pedido::with('estado')->whereKey($ruta->entregas()->pendientes()->pluck('pedido_id'))
                ->orderBy('id')->lockForUpdate()->get();
            if ($pedidos->isEmpty()) {
                $this->rechazar('No se puede iniciar: la ruta no lleva ningún pedido. Asígnele pedidos desde cada pedido.');
            }
            $sinPreparar = $pedidos->reject(fn ($p) => $p->tieneEstado(Pedido::PREPARANDO, Pedido::NO_RECIBIDO));
            if ($sinPreparar->isNotEmpty()) {
                $this->rechazar('No se puede iniciar: falta preparar '.$sinPreparar->pluck('codigo')->join(', ', ' y ').'.');
            }
            $enRuta = EstadoPedido::where('nombre', Pedido::EN_RUTA)->value('id');
            foreach ($pedidos as $pedido) {
                $pedido->update(['estado_pedido_id' => $enRuta]);
            }

            $ruta->update(['estado_ruta_id' => $this->estadoId(Ruta::EN_CURSO), 'hora_salida' => $hora]);

            return $ruta->load(self::RELACIONES);
        });
    }

    /** De regreso → Finalizada: el vehículo volvió. Registra la hora de regreso. */
    public function finalizar(int $id, ?CarbonInterface $hora = null): Ruta
    {
        $hora ??= now();

        return DB::transaction(function () use ($id, $hora) {
            $ruta = $this->bloquear($id);
            if ($ruta->tieneEstado(Ruta::EN_CURSO)) {
                $pendientes = Pedido::whereKey($ruta->entregas()->pendientes()->pluck('pedido_id'))->orderBy('id')->pluck('codigo');
                $this->rechazar('No se puede finalizar: falta marcar '.$pendientes->join(', ', ' y ').' como entregado o no recibido.');
            }
            $this->exigirEstado($ruta, 'Solo se finaliza una ruta que viene de regreso.', Ruta::DE_REGRESO);
            $ruta->update(['estado_ruta_id' => $this->estadoId(Ruta::FINALIZADA), 'hora_regreso' => $hora]);

            return $ruta->load(self::RELACIONES);
        });
    }

    /**
     * En curso → De regreso, cuando ya no le queda ningún pedido por marcar.
     * La llama PedidoService al marcar una entrega (dentro de su transacción).
     */
    public function marcarRegresoSiTermino(int $id): void
    {
        $ruta = $this->bloquear($id);
        if ($ruta->tieneEstado(Ruta::EN_CURSO) && ! $ruta->entregas()->pendientes()->exists()) {
            $ruta->update(['estado_ruta_id' => $this->estadoId(Ruta::DE_REGRESO)]);
        }
    }

    /** Programada → Cancelada. */
    public function cancelar(int $id): Ruta
    {
        return DB::transaction(function () use ($id) {
            $ruta = $this->bloquear($id);
            $this->exigirEstado($ruta, 'Solo se puede cancelar una ruta programada.', Ruta::PROGRAMADA);
            $this->liberarPedidos($ruta);
            $ruta->update(['estado_ruta_id' => $this->estadoId(Ruta::CANCELADA)]);

            return $ruta->load(self::RELACIONES);
        });
    }

    /** Las rutas en curso o finalizadas se conservan como historial. */
    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $ruta = $this->bloquear($id);
            $this->exigirEstado($ruta, 'Solo se pueden eliminar rutas programadas o canceladas.', Ruta::PROGRAMADA, Ruta::CANCELADA);
            $this->liberarPedidos($ruta);
            if ($ruta->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar la ruta.');
            }
        });
    }

    /** Restaura desde la papelera si su vehículo y su personal siguen activos. */
    public function restaurar(int $id): Ruta
    {
        return DB::transaction(function () use ($id) {
            $ruta = Ruta::onlyTrashed()->lockForUpdate()->findOrFail($id);

            $empleados = $ruta->personal()->pluck('empleado_id');
            if (! Vehiculo::whereKey($ruta->vehiculo_id)->exists() || Empleado::whereKey($empleados)->count() !== $empleados->count()) {
                $this->rechazar('No se puede restaurar: su vehículo o alguien del personal está dado de baja.');
            }
            if ($ruta->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar la ruta.');
            }

            return $ruta->load(self::RELACIONES);
        });
    }

    /**
     * Deja exactamente el personal indicado. Como unique(ruta_id, empleado_id)
     * cuenta también la papelera, quien vuelve a la ruta se restaura.
     *
     * @param  list<array{empleado_id:int,rol_ruta_id:int}>  $personal
     */
    private function sincronizarPersonal(Ruta $ruta, array $personal): void
    {
        $actuales = RutaEmpleado::withTrashed()->where('ruta_id', $ruta->id)->lockForUpdate()->get()->keyBy('empleado_id');

        foreach ($personal as $fila) {
            $actual = $actuales->pull((int) $fila['empleado_id']);
            if ($actual === null) {
                $ruta->personal()->create(['empleado_id' => $fila['empleado_id'], 'rol_ruta_id' => $fila['rol_ruta_id']]);

                continue;
            }
            if ($actual->trashed()) {
                $actual->restore();
            }
            $actual->update(['rol_ruta_id' => $fila['rol_ruta_id']]);
        }

        foreach ($actuales as $sobrante) {
            if (! $sobrante->trashed()) {
                $sobrante->delete();
            }
        }
    }

    /**
     * Conductor y repartidores como filas de ruta_empleados, con su rol.
     *
     * @return list<array{empleado_id:int,rol_ruta_id:int}>
     */
    private function personal(array $datos): array
    {
        $rol = fn (string $nombre) => RolRuta::where('nombre', $nombre)->firstOrFail()->id;
        $repartidores = $datos['repartidores'] ?? [];
        // Quien tiene cargo Ayudante va como ayudante; los demás, como repartidores.
        $ayudantes = Empleado::whereKey($repartidores)->whereHas('cargo', fn ($c) => $c->where('nombre', 'Ayudante'))->pluck('id')->all();
        $papel = fn ($id) => $rol(in_array((int) $id, $ayudantes, true) ? RolRuta::AYUDANTE : RolRuta::REPARTIDOR);

        $conductor = empty($datos['conductor_id']) ? [] // se asigna después, antes de iniciar
            : [['empleado_id' => (int) $datos['conductor_id'], 'rol_ruta_id' => $rol(RolRuta::CONDUCTOR)]];

        return [
            ...$conductor,
            ...array_map(fn ($id) => ['empleado_id' => (int) $id, 'rol_ruta_id' => $papel($id)], $repartidores),
        ];
    }

    /**
     * El vehículo y el personal no pueden ir en otra ruta programada o en curso
     * ese día. Se bloquean sus filas para que dos rutas guardadas a la vez no
     * tomen al mismo empleado.
     */
    private function exigirDisponibles(array $datos, ?int $rutaId = null): void
    {
        $conductorId = empty($datos['conductor_id']) ? null : (int) $datos['conductor_id'];
        $empleados = array_filter([$conductorId, ...array_map('intval', $datos['repartidores'] ?? [])]);
        Vehiculo::whereKey($datos['vehiculo_id'])->lockForUpdate()->first();
        Empleado::whereKey($empleados)->orderBy('id')->lockForUpdate()->get();

        $disponibilidad = app(RutaQuery::class)->disponibilidad($datos['fecha'], $rutaId);
        $ocupado = fn (string $lista, int $id) => $disponibilidad[$lista]->firstWhere('id', $id);
        $errores = [];

        if (($vehiculo = $ocupado('vehiculos', (int) $datos['vehiculo_id'])) && $vehiculo['ocupado']) {
            $errores['vehiculo_id'] = "El vehículo ya va en la ruta {$vehiculo['ocupado']} ese día.";
        }
        if ($conductorId && ($conductor = $ocupado('conductores', $conductorId)) && $conductor['ocupado']) {
            $errores['conductor_id'] = "{$conductor['texto']} ya va en la ruta {$conductor['ocupado']} ese día.";
        }
        $ocupados = collect($datos['repartidores'] ?? [])->map(fn ($id) => $ocupado('repartidores', (int) $id))
            ->filter(fn ($a) => $a && $a['ocupado'])->map(fn ($a) => "{$a['texto']} ({$a['ocupado']})");
        if ($ocupados->isNotEmpty()) {
            $errores['repartidores'] = 'Ya van en otra ruta ese día: '.$ocupados->join(', ', ' y ').'.';
        }

        if ($errores) {
            throw ValidationException::withMessages($errores);
        }
    }

    /** Deja sin ruta a sus pedidos: sus viajes van a la papelera (uno por uno, con su auditoría). */
    private function liberarPedidos(Ruta $ruta): void
    {
        foreach ($ruta->entregas()->pendientes()->lockForUpdate()->get() as $entrega) {
            $entrega->delete();
        }
    }

    private function bloquear(int $id): Ruta
    {
        return Ruta::with('estado')->lockForUpdate()->findOrFail($id);
    }

    private function exigirEstado(Ruta $ruta, string $mensaje, string ...$estados): void
    {
        if (! $ruta->tieneEstado(...$estados)) {
            $this->rechazar($mensaje);
        }
    }

    private function rechazar(string $mensaje): never
    {
        throw ValidationException::withMessages(['ruta' => $mensaje]);
    }

    private function estadoId(string $nombre): int
    {
        return EstadoRuta::where('nombre', $nombre)->firstOrFail()->id;
    }

    /** RUT-000001, RUT-000002… El unique de "codigo" protege ante cualquier choque. */
    private function siguienteCodigo(): string
    {
        $ultimo = Ruta::withTrashed()->lockForUpdate()->orderByDesc('id')->value('codigo');
        $numero = $ultimo ? ((int) substr($ultimo, 4)) + 1 : 1;

        return 'RUT-'.str_pad((string) $numero, 6, '0', STR_PAD_LEFT);
    }
}
