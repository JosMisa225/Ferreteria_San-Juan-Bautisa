<?php

namespace App\Models;

/**
 * Catálogo: tipos de vehículo.
 * Sus relaciones se agregan con el módulo que lo usa.
 */
class TipoVehiculo extends ModelBase
{
    protected $table = 'tipos_vehiculo';

    protected $fillable = ['nombre'];
}
