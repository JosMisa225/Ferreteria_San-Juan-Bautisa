<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: estados de venta.
 * EstadoVenta 1 → Venta 0..N
 */
class EstadoVenta extends ModelBase
{
    protected $table = 'estados_venta';

    protected $fillable = ['nombre'];

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'estado_venta_id');
    }
}
