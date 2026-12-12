<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: estados de cotización.
 * EstadoCotizacion 1 → Cotizacion 0..N
 */
class EstadoCotizacion extends ModelBase
{
    protected $table = 'estados_cotizacion';

    protected $fillable = ['nombre'];

    public function cotizaciones(): HasMany
    {
        return $this->hasMany(Cotizacion::class, 'estado_cotizacion_id');
    }
}
