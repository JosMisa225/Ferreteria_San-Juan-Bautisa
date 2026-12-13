<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: tipos de vehículo.
 * TipoVehiculo 1 → ModeloVehiculo 0..N (y por ellos, sus vehículos)
 */
class TipoVehiculo extends ModelBase
{
    protected $table = 'tipos_vehiculo';

    protected $fillable = ['nombre'];

    public function modelos(): HasMany
    {
        return $this->hasMany(ModeloVehiculo::class, 'tipo_vehiculo_id');
    }
}
