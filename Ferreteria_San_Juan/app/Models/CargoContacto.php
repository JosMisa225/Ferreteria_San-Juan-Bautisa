<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: cargos de los contactos de empresa.
 * CargoContacto 1 → ContactoEmpresa 0..N
 */
class CargoContacto extends ModelBase
{
    protected $table = 'cargos_contacto';

    protected $fillable = ['nombre'];

    public function contactos(): HasMany
    {
        return $this->hasMany(ContactoEmpresa::class, 'cargo_contacto_id');
    }
}
