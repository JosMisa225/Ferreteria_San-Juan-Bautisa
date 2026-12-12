<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Empresa: proveedores y clientes jurídicos (constructoras, contratistas).
 * Empresa 1 → Cliente 0..1
 */
class Empresa extends ModelBase
{
    protected $table = 'empresas';

    protected $fillable = ['razon_social', 'rtn', 'correo', 'direccion'];

    public function cliente(): HasOne
    {
        return $this->hasOne(Cliente::class, 'empresa_id');
    }
}
