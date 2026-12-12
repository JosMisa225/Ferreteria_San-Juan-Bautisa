<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de una cotización: producto, cantidad y precio ofrecido.
 * DetalleCotizacion → Cotizacion exactamente 1 (N:1)
 * DetalleCotizacion → Producto   exactamente 1 (N:1)
 */
class DetalleCotizacion extends ModelBase
{
    protected $table = 'detalle_cotizacion';

    protected $fillable = ['producto_id', 'cantidad', 'precio_unitario'];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'precio_unitario' => 'decimal:2',
        ];
    }

    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id');
    }

    public function producto(): BelongsTo
    {
        // withTrashed: la línea conserva su producto aunque luego se elimine.
        return $this->belongsTo(Producto::class, 'producto_id')->withTrashed();
    }

    public function subtotal(): float
    {
        return round((float) $this->cantidad * (float) $this->precio_unitario, 2);
    }
}
