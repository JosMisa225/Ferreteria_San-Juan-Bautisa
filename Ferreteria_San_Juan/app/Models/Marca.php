<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: marcas de productos.
 * Marca 1 → Producto 0..N (la marca es opcional en el producto: la arena no tiene)
 * Marca N:M Proveedor (marca_proveedor): quién la distribuye.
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

    public function proveedores(): BelongsToMany
    {
        return $this->belongsToMany(Proveedor::class, 'marca_proveedor', 'marca_id', 'proveedor_id')
            ->withTimestamps();
    }
}
