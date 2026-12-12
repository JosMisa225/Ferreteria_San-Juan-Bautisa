<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de una venta: producto, cantidad y precio cobrado (sin ISV).
 * DetalleVenta → Venta    exactamente 1 (N:1)
 * DetalleVenta → Producto exactamente 1 (N:1)
 */
class DetalleVenta extends ModelBase
{
    protected $table = 'detalle_venta';

    protected $fillable = ['producto_id', 'cantidad', 'precio_unitario'];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'precio_unitario' => 'decimal:2',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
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
