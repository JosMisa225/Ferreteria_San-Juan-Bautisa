<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modelo de vehículo (Hilux, NPR…), único dentro de su marca.
 * ModeloVehiculo → MarcaVehiculo exactamente 1 (N:1)
 * ModeloVehiculo → TipoVehiculo exactamente 1 (N:1): el modelo define el tipo
 * ModeloVehiculo 1 → Vehiculo 0..N
 */
class ModeloVehiculo extends ModelBase
{
    protected $table = 'modelos_vehiculo';

    protected $fillable = ['marca_vehiculo_id', 'tipo_vehiculo_id', 'nombre'];

    public function marca(): BelongsTo
    {
        return $this->belongsTo(MarcaVehiculo::class, 'marca_vehiculo_id')->withTrashed();
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoVehiculo::class, 'tipo_vehiculo_id')->withTrashed();
    }

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class, 'modelo_vehiculo_id');
    }
}
