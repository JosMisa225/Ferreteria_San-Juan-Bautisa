<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Factura fiscal de una venta.
 * Factura → Venta exactamente 1 (1:1, unique en venta_id)
 * Factura → Cai   exactamente 1 (N:1; unique compuesto cai_id + correlativo)
 */
class Factura extends ModelBase
{
    protected $table = 'facturas';

    protected $fillable = ['venta_id', 'cai_id', 'correlativo', 'fecha_emision'];

    protected function casts(): array
    {
        return [
            'correlativo' => 'integer',
            'fecha_emision' => 'datetime',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    public function cai(): BelongsTo
    {
        return $this->belongsTo(Cai::class, 'cai_id')->withTrashed();
    }

    /** Formato SAR: 000-001-01-00000025 */
    public function numero(): string
    {
        return sprintf('%s-%s-%s-%08d',
            $this->cai->establecimiento, $this->cai->punto_emision, $this->cai->tipo_documento, $this->correlativo);
    }
}
