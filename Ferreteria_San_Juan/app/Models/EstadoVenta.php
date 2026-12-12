<?php

namespace App\Models;

/**
 * Catálogo: estados de venta.
 * Sus relaciones se agregan con el módulo que lo usa.
 */
class EstadoVenta extends ModelBase
{
    protected $table = 'estados_venta';

    protected $fillable = ['nombre'];
}
