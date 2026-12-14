<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Salida de reparto: un vehículo y su personal en una fecha.
 * Ruta → Vehiculo exactamente 1 (N:1)
 * Ruta → EstadoRuta exactamente 1 (N:1)
 * Ruta N:M Empleado a través de RutaEmpleado (0..N; el conductor es obligatorio para iniciarla)
 * Ruta N:M Pedido a través de EntregaRuta (entregas_ruta): lo que lleva y cómo terminó cada entrega.
 *
 * Programada → En curso → Finalizada, o Programada → Cancelada.
 * Se finaliza sola cuando bodega marca el último de sus pedidos (Entregado o
 * No recibido): eso lo hace cuando el personal ya regresó.
 */
class Ruta extends ModelBase
{
    public const PROGRAMADA = 'Programada';

    public const EN_CURSO = 'En curso';

    /** Ya se marcaron todas sus entregas; el vehículo viene de vuelta. */
    public const FINALIZADA = 'Finalizada';

    public const CANCELADA = 'Cancelada';

    protected $table = 'rutas';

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

    /** En la calle: ya salió y todavía no se marcan todos sus pedidos. */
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
}
