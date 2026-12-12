<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: estados de pedido.
 * EstadoPedido 1 → Pedido 0..N
 */
class EstadoPedido extends ModelBase
{
    protected $table = 'estados_pedido';

    protected $fillable = ['nombre'];

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'estado_pedido_id');
    }
}
