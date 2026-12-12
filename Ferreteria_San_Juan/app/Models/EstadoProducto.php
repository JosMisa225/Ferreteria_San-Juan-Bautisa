<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: estados del producto (Activo, Descontinuado).
 * EstadoProducto 1 → Producto 0..N
 */
class EstadoProducto extends ModelBase
{
    protected $table = 'estados_producto';

    protected $fillable = ['nombre'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'estado_producto_id');
    }
}
