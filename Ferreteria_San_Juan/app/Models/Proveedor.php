<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Proveedor: una empresa a la que la ferretería le compra.
 * Proveedor → Empresa exactamente 1 (1:1, unique en empresa_id).
 * Proveedor 1 → Compra 0..N
 * Sus teléfonos y contactos pertenecen a la empresa, que también puede
 * ser cliente jurídico (la misma empresa, el mismo RTN).
 */
class Proveedor extends ModelBase
{
    protected $table = 'proveedores';

    protected $fillable = ['empresa_id'];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id')->withTrashed();
    }

    /**
     * Contactos de su empresa: se unen por empresa_id en ambas tablas
     * (clave foránea y clave local), sin pasar por la tabla empresas.
     */
    public function contactos(): HasMany
    {
        return $this->hasMany(ContactoEmpresa::class, 'empresa_id', 'empresa_id')->orderBy('id');
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'proveedor_id');
    }
}
