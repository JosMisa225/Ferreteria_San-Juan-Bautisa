<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: marcas de productos.
 * Marca 1 → Producto 0..N
 */
class Marca extends ModelBase
{
    protected $table = 'marcas';

    protected $fillable = ['nombre'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'marca_id');
    }
}
