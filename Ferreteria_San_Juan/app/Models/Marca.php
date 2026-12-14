<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: marcas de productos.
 * Marca 1 → Producto 0..N (la marca es opcional en el producto: la arena no tiene)
 * Solo se usa en los productos: no se relaciona con proveedores (ellos surten por categoría).
 */
class Marca extends ModelBase
{
    protected $table = 'marcas';

    /** Letras, números y signos comunes en marcas (3M, Black & Decker, Sherwin-Williams). */
    public const REGEX = "/^(?=.*[\\p{L}\\p{N}])[\\p{L}\\p{N} .&'+\\/-]+$/u";

    protected $fillable = ['nombre'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'marca_id');
    }
}
