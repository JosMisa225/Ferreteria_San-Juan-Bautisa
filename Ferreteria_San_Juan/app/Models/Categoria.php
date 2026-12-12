<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: categorías de productos (Herramientas, Fontanería...).
 * Categoria 1 → Producto 0..N
 */
class Categoria extends ModelBase
{
    protected $table = 'categorias';

    protected $fillable = ['nombre'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'categoria_id');
    }
}
