<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Empresa (proveedor y/o cliente jurídico).
 *   Empresa 1 → Cliente 0..1   (1:1)
 *   Empresa 1 → Proveedor 0..1 (1:1)
 *   Empresa 1 → Telefono 0..N
 *   Empresa 1 → ContactoEmpresa 0..N (personas con un cargo)
 */
class Empresa extends ModelBase
{
    protected $table = 'empresas';

    protected $fillable = ['razon_social', 'rtn', 'correo', 'direccion'];

    public function cliente(): HasOne
    {
        return $this->hasOne(Cliente::class, 'empresa_id');
    }

    public function proveedor(): HasOne
    {
        return $this->hasOne(Proveedor::class, 'empresa_id');
    }

    public function telefonos(): HasMany
    {
        return $this->hasMany(Telefono::class, 'empresa_id')->orderBy('id');
    }

    public function contactos(): HasMany
    {
        return $this->hasMany(ContactoEmpresa::class, 'empresa_id')->orderBy('id');
    }
}
