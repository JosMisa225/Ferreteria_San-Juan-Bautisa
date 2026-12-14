<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Auth;

/**
 * Salida de reparto: un vehículo y su personal en una fecha.
 * Ruta → Vehiculo exactamente 1 (N:1)
 * Ruta → EstadoRuta exactamente 1 (N:1)
 * Ruta N:M Empleado a través de RutaEmpleado (0..N; el conductor es obligatorio para iniciarla)
 * Ruta N:M Pedido a través de EntregaRuta (entregas_ruta): lo que lleva y cómo terminó cada entrega.
 *
 * Programada → En curso → De regreso → Finalizada, o Programada → Cancelada.
 * Pasa sola a «De regreso» cuando todos sus pedidos quedan Entregados o No
 * recibidos; el bodeguero la finaliza cuando el vehículo vuelve.
 */
class Ruta extends ModelBase
{
    public const PROGRAMADA = 'Programada';

    public const EN_CURSO = 'En curso';

    /** Ya se marcaron todas sus entregas; el vehículo viene de vuelta. */
    public const DE_REGRESO = 'De regreso';

    public const FINALIZADA = 'Finalizada';

    public const CANCELADA = 'Cancelada';

    protected $table = 'rutas';

    /**
     * Ámbito global: con una cuenta de rol Repartidor, toda consulta de rutas
     * (listado, detalle, API) devuelve solo aquellas en que va o ha ido su
     * empleado. Así la regla vale igual en la web y en la API.
     */
    protected static function booted(): void
    {
        parent::booted();

        static::addGlobalScope('repartidor', function (Builder $consulta) {
            $usuario = Auth::user();
            if ($usuario instanceof User && $usuario->esRepartidor()) {
                $consulta->whereHas('personal', fn ($p) => $p->where('empleado_id', $usuario->empleado_id));
            }
        });
    }

    protected $fillable = ['codigo', 'vehiculo_id', 'estado_ruta_id', 'fecha', 'hora_salida', 'hora_regreso', 'observacion'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'hora_salida' => 'datetime',
            'hora_regreso' => 'datetime',
        ];
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id')->withTrashed();
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoRuta::class, 'estado_ruta_id')->withTrashed();
    }

    public function personal(): HasMany
    {
        return $this->hasMany(RutaEmpleado::class, 'ruta_id')->orderBy('rol_ruta_id')->orderBy('id');
    }

    /** Rutas que todavía ocupan vehículo y personal: programadas, en curso o de regreso. */
    public function scopeAbiertas(Builder $consulta): void
    {
        $consulta->whereHas('estado', fn ($e) => $e->whereIn('nombre', [self::PROGRAMADA, self::EN_CURSO, self::DE_REGRESO]));
    }

    /** En la calle: ya salió y todavía no se finaliza (en curso o de regreso). */
    public function scopeEnCurso(Builder $consulta): void
    {
        $consulta->whereHas('estado', fn ($e) => $e->whereIn('nombre', [self::EN_CURSO, self::DE_REGRESO]));
    }

    public function tieneEstado(string ...$estados): bool
    {
        return in_array($this->estado?->nombre, $estados, true);
    }

    /** Participación del conductor, o null. */
    public function conductor(): ?RutaEmpleado
    {
        return $this->personal->first(fn ($p) => $p->rol?->nombre === RolRuta::CONDUCTOR);
    }

    /** Viajes de pedidos en esta ruta, con su resultado. */
    public function entregas(): HasMany
    {
        return $this->hasMany(EntregaRuta::class, 'ruta_id')->orderBy('id');
    }

    /** Pedidos que lleva o llevó (a través de entregas_ruta). */
    public function pedidos(): HasManyThrough
    {
        return $this->hasManyThrough(Pedido::class, EntregaRuta::class, 'ruta_id', 'id', 'id', 'pedido_id');
    }

    /**
     * Una ruta va a una sola ciudad: la de los pedidos que ya lleva (sin contar
     * $exceptoPedidoId). Devuelve la dirección de uno de ellos, o null si aún no lleva.
     */
    public function direccionDeDestino(?int $exceptoPedidoId = null): ?DireccionCliente
    {
        return DireccionCliente::withTrashed()
            ->whereHas('pedidos.entregas', fn ($e) => $e->where('ruta_id', $this->id)
                ->when($exceptoPedidoId, fn ($e) => $e->where('pedido_id', '!=', $exceptoPedidoId)))
            ->first();
    }

    /** ¿Este empleado va en la ruta? */
    public function llevaA(?int $empleadoId): bool
    {
        return $empleadoId !== null && $this->personal()->where('empleado_id', $empleadoId)->exists();
    }
}
