<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Proveedor: una empresa a la que la ferretería le compra.
 * Proveedor → Empresa exactamente 1 (1:1, unique en empresa_id).
 * Proveedor 1 → Compra 0..N
 * Proveedor N:M Categoria (categoria_proveedor): lo que surte; mínimo una.
 * Sus teléfonos y correo pertenecen a la empresa, que también puede
 * ser cliente jurídico (la misma empresa, el mismo RTN). Cada teléfono puede
 * llevar el nombre de quien atiende en él (telefonos.contacto).
 */
class Proveedor extends ModelBase
{
    protected $table = 'proveedores';

    protected $fillable = ['empresa_id'];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id')->withTrashed();
    }

    /** Categorías de productos que surte. */
    public function categorias(): BelongsToMany
    {
        return $this->belongsToMany(Categoria::class, 'categoria_proveedor', 'proveedor_id', 'categoria_id')
            ->withTimestamps()->orderBy('categorias.nombre');
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'proveedor_id');
    }
}
