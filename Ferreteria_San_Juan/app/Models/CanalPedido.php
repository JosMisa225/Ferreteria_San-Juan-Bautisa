<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: canales por los que llega un pedido.
 * CanalPedido 1 → Pedido 0..N
 */
class CanalPedido extends ModelBase
{
    protected $table = 'canales_pedido';

    protected $fillable = ['nombre'];

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'canal_pedido_id');
    }
}
