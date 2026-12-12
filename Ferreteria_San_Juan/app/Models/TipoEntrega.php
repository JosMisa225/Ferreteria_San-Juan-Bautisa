<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: tipos de entrega.
 * TipoEntrega 1 → Pedido 0..N
 */
class TipoEntrega extends ModelBase
{
    protected $table = 'tipos_entrega';

    protected $fillable = ['nombre'];

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'tipo_entrega_id');
    }
}
