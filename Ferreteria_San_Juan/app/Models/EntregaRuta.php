<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un viaje de un pedido en una ruta (asociación auditada Ruta N:M Pedido).
 *   EntregaRuta → Ruta, Pedido exactamente 1 (N:1); unique(ruta_id, pedido_id)
 *   EntregaRuta → EstadoPedido 0..1: el resultado (Entregado o No recibido);
 *                 null mientras está asignado o va en camino.
 * Quién lo asignó es created_by; quién marcó el resultado, updated_by.
 */
class EntregaRuta extends ModelBase
{
    protected $table = 'entregas_ruta';

    protected $fillable = ['ruta_id', 'pedido_id', 'estado_pedido_id', 'fecha_resultado', 'observacion'];

    protected function casts(): array
    {
        return ['fecha_resultado' => 'datetime'];
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class, 'ruta_id')->withTrashed();
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id')->withTrashed();
    }

    public function resultado(): BelongsTo
    {
        return $this->belongsTo(EstadoPedido::class, 'estado_pedido_id')->withTrashed();
    }

    /** Viajes sin resultado: asignados o en camino. */
    public function scopePendientes(Builder $consulta): void
    {
        $consulta->whereNull('estado_pedido_id');
    }

    public function estaPendiente(): bool
    {
        return $this->estado_pedido_id === null;
    }
}
