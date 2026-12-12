<?php

namespace App\Models;

/**
 * Catálogo: cargos de los contactos de empresa.
 * Sus relaciones se agregan con el módulo que lo usa.
 */
class CargoContacto extends ModelBase
{
    protected $table = 'cargos_contacto';

    protected $fillable = ['nombre'];
}
