<?php

namespace App\Models;

/**
 * Catálogo: estados de cotización.
 * Sus relaciones se agregan con el módulo que lo usa.
 */
class EstadoCotizacion extends ModelBase
{
    protected $table = 'estados_cotizacion';

    protected $fillable = ['nombre'];
}
