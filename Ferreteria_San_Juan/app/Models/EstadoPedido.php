<?php

namespace App\Models;

/**
 * Catálogo: estados de pedido.
 * Sus relaciones se agregan con el módulo que lo usa.
 */
class EstadoPedido extends ModelBase
{
    protected $table = 'estados_pedido';

    protected $fillable = ['nombre'];
}
