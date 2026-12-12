<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Dirección de entrega de un cliente.
 * DireccionCliente → Cliente exactamente 1 (N:1)
 * DireccionCliente 1 → Pedido 0..N
 */
class DireccionCliente extends ModelBase
{
    protected $table = 'direcciones_cliente';

    protected $fillable = ['direccion', 'referencia', 'ciudad'];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withTrashed();
    }

    /** Texto en una línea: «Barrio El Centro, Choluteca (frente al parque)». */
    public function textoCompleto(): string
    {
        return $this->direccion.', '.$this->ciudad.($this->referencia ? " ({$this->referencia})" : '');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'direccion_cliente_id');
    }
}
