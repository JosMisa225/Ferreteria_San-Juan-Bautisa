<?php

namespace App\Models;

/**
 * Catálogo: tipos de entrega.
 * Sus relaciones se agregan con el módulo que lo usa.
 */
class TipoEntrega extends ModelBase
{
    protected $table = 'tipos_entrega';

    protected $fillable = ['nombre'];
}
