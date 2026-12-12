<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: tipos de vehículo.
 * TipoVehiculo 1 → Vehiculo 0..N
 */
class TipoVehiculo extends ModelBase
{
    protected $table = 'tipos_vehiculo';

    protected $fillable = ['nombre'];

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class, 'tipo_vehiculo_id');
    }
}
