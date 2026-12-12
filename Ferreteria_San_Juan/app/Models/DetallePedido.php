<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de un pedido: producto, cantidad que va en esta entrega y precio (sin ISV).
 * DetallePedido → Pedido   exactamente 1 (N:1)
 * DetallePedido → Producto exactamente 1 (N:1)
 */
class DetallePedido extends ModelBase
{
    protected $table = 'detalle_pedido';

    protected $fillable = ['producto_id', 'cantidad', 'precio_unitario'];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'precio_unitario' => 'decimal:2',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id')->withTrashed();
    }

    public function subtotal(): float
    {
        return round((float) $this->cantidad * (float) $this->precio_unitario, 2);
    }
}
