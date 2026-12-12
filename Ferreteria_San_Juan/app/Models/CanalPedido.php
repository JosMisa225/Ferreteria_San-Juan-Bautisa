<?php

namespace App\Models;

/**
 * Catálogo: canales por los que llega un pedido.
 * Sus relaciones se agregan con el módulo que lo usa.
 */
class CanalPedido extends ModelBase
{
    protected $table = 'canales_pedido';

    protected $fillable = ['nombre'];
}
