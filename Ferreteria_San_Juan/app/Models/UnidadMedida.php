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

    /** Nombre con letras (Metro, Metro cúbico, Galón). */
    public const REGEX_NOMBRE = "/^\\p{L}[\\p{L} .'-]*$/u";

    /** Abreviatura corta: und, m, m³, lb, gal, qq. */
    public const REGEX_ABREVIATURA = '/^\\p{L}[\\p{L}\\p{N}²³.\\/]*$/u';

    protected $fillable = ['nombre', 'abreviatura'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'unidad_medida_id');
    }
}
