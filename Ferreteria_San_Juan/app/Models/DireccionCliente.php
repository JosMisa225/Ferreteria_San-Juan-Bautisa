<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dirección de entrega de un cliente.
 * DireccionCliente → Cliente exactamente 1 (N:1)
 */
class DireccionCliente extends ModelBase
{
    protected $table = 'direcciones_cliente';

    protected $fillable = ['direccion', 'referencia', 'ciudad'];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }
}
