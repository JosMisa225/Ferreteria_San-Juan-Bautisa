<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: categorías de productos (Herramientas, Fontanería...).
 * Categoria 1 → Producto 0..N
 * Categoria N:M Proveedor (categoria_proveedor): quién la surte.
 */
class Categoria extends ModelBase
{
    protected $table = 'categorias';

    protected $fillable = ['nombre'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'categoria_id');
    }

    public function proveedores(): BelongsToMany
    {
        return $this->belongsToMany(Proveedor::class, 'categoria_proveedor', 'categoria_id', 'proveedor_id')->withTimestamps();
    }
}
