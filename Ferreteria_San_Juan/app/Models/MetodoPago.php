<?php

namespace App\Models;

/**
 * Catálogo: métodos de pago.
 * Sus relaciones se agregan con el módulo que lo usa.
 */
class MetodoPago extends ModelBase
{
    protected $table = 'metodos_pago';

    protected $fillable = ['nombre'];
}
