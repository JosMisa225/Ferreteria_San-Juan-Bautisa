<?php

namespace App\Models;

/**
 * Catálogo: roles del personal en una ruta.
 * Sus relaciones se agregan con el módulo que lo usa.
 */
class RolRuta extends ModelBase
{
    protected $table = 'roles_ruta';

    protected $fillable = ['nombre'];
}
