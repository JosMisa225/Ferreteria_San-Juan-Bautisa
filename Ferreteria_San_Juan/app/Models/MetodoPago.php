<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: métodos de pago.
 * MetodoPago 1 → Venta 0..N
 * MetodoPago 1 → Pedido 0..N
 */
class MetodoPago extends ModelBase
{
    /** Único método que no lleva referencia: se anota con cuánto paga y se da cambio. */
    public const EFECTIVO = 'Efectivo';

    protected $table = 'metodos_pago';

    /** Nombre con letras (Tarjeta de crédito, Transferencia, Depósito). */
    public const REGEX = "/^\\p{L}[\\p{L}\\p{N} .'\\/-]*$/u";

    protected $fillable = ['nombre'];

    public function esEfectivo(): bool
    {
        return $this->nombre === self::EFECTIVO;
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'metodo_pago_id');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'metodo_pago_id');
    }
}
