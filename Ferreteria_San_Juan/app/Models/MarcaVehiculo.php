<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Marca de vehículo (Toyota, Isuzu…). Se registra al guardar un vehículo.
 * MarcaVehiculo 1 → ModeloVehiculo 0..N
 */
class MarcaVehiculo extends ModelBase
{
    protected $table = 'marcas_vehiculo';

    protected $fillable = ['nombre'];

    public function modelos(): HasMany
    {
        return $this->hasMany(ModeloVehiculo::class, 'marca_vehiculo_id');
    }
}
