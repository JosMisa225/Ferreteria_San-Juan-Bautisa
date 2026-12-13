<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Empresa (proveedor y/o cliente jurídico).
 *   Empresa 1 → Cliente 0..1   (1:1)
 *   Empresa 1 → Proveedor 0..1 (1:1)
 *   Empresa 1 → Telefono 0..N
 */
class Empresa extends ModelBase
{
    /** Letras y números con signos comunes de nombres de empresa; al menos una letra. */
    public const REGEX_RAZON_SOCIAL = '/^(?=.*\p{L})[\p{L}\p{N} .,&\'()\/-]+$/u';

    public const MENSAJE_RAZON_SOCIAL = 'La razón social debe llevar letras; solo admite números, espacios y los signos . , & \' ( ) / -';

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
}
