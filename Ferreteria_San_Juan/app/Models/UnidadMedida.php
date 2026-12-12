<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: unidades de venta (Unidad, Metro, Saco...).
 * UnidadMedida 1 → Producto 0..N
 */
class UnidadMedida extends ModelBase
{
    protected $table = 'unidades_medida';

    protected $fillable = ['nombre', 'abreviatura'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'unidad_medida_id');
    }
}
