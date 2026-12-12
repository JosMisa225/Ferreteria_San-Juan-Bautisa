<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de una compra: producto, cantidad y costo pagado al proveedor.
 * DetalleCompra → Compra   exactamente 1 (N:1)
 * DetalleCompra → Producto exactamente 1 (N:1)
 */
class DetalleCompra extends ModelBase
{
    protected $table = 'detalle_compra';

    protected $fillable = ['producto_id', 'cantidad', 'costo_unitario'];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'costo_unitario' => 'decimal:2',
        ];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id')->withTrashed();
    }

    public function subtotal(): float
    {
        return round((float) $this->cantidad * (float) $this->costo_unitario, 2);
    }
}
