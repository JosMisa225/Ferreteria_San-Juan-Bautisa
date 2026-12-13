<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

/**
 * Salida de reparto: un vehículo y su personal en una fecha.
 * Ruta → Vehiculo exactamente 1 (N:1)
 * Ruta → EstadoRuta exactamente 1 (N:1)
 * Ruta N:M Empleado a través de RutaEmpleado (0..N; el conductor es obligatorio para iniciarla)
 * Ruta 1 → Pedido 0..N
 *
 * Programada → En curso → Finalizada, o Programada → Cancelada.
 */
class Ruta extends ModelBase
{
    public const PROGRAMADA = 'Programada';

    public const EN_CURSO = 'En curso';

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

    /** Rutas que todavía ocupan vehículo y personal: programadas o en curso. */
    public function scopeAbiertas(Builder $consulta): void
    {
        $consulta->whereHas('estado', fn ($e) => $e->whereIn('nombre', [self::PROGRAMADA, self::EN_CURSO]));
    }

    public function scopeEnCurso(Builder $consulta): void
    {
        $consulta->whereHas('estado', fn ($e) => $e->where('nombre', self::EN_CURSO));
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

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'ruta_id');
    }
}
