<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo de cargos laborales (Administrador, Vendedor, Cajero...).
 * Cargo 1 → Empleado 0..N
 */
class Cargo extends ModelBase
{
    protected $table = 'cargos';

    protected $fillable = ['nombre'];

    public function empleados(): HasMany
    {
        return $this->hasMany(Empleado::class, 'cargo_id');
    }
}
