<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: estados de una ruta de reparto.
 * EstadoRuta 1 → Ruta 0..N
 */
class EstadoRuta extends ModelBase
{
    protected $table = 'estados_ruta';

    protected $fillable = ['nombre'];

    public function rutas(): HasMany
    {
        return $this->hasMany(Ruta::class, 'estado_ruta_id');
    }
}
