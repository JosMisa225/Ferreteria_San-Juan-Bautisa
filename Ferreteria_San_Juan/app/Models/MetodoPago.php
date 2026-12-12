<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: métodos de pago.
 * MetodoPago 1 → Venta 0..N
 */
class MetodoPago extends ModelBase
{
    protected $table = 'metodos_pago';

    protected $fillable = ['nombre'];

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'metodo_pago_id');
    }
}
