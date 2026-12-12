<?php

namespace App\Models;

/**
 * Catálogo: estados de una ruta de reparto.
 * Sus relaciones se agregan con el módulo que lo usa.
 */
class EstadoRuta extends ModelBase
{
    protected $table = 'estados_ruta';

    protected $fillable = ['nombre'];
}
