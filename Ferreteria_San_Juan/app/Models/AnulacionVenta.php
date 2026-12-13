<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Motivo por el que se anuló una venta.
 * AnulacionVenta → Venta exactamente 1 (1:1, unique en venta_id).
 * Quién la anuló y cuándo: created_by y created_at (auditoría de ModelBase).
 */
class AnulacionVenta extends ModelBase
{
    protected $table = 'anulaciones_venta';

    protected $fillable = ['venta_id', 'motivo'];

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id')->withTrashed();
    }
}
