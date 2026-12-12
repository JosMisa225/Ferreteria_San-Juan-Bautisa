<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kardex: cada entrada o salida de un producto.
 * Cantidad siempre positiva; la naturaleza del tipo dice si suma o resta.
 * Origen: como máximo uno de compra / venta / pedido (ninguno = ajuste).
 *   MovimientoInventario → Producto, TipoMovimiento, Empleado: exactamente 1
 *   MovimientoInventario → Venta 0..1 (N:1)
 *   MovimientoInventario → Compra 0..1 (N:1)
 */
class MovimientoInventario extends ModelBase
{
    protected $table = 'movimientos_inventario';

    protected $fillable = [
        'producto_id',
        'tipo_movimiento_id',
        'empleado_id',
        'cantidad',
        'compra_id',
        'venta_id',
        'pedido_id',
        'observacion',
        'fecha',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'fecha' => 'datetime',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id')->withTrashed();
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoMovimiento::class, 'tipo_movimiento_id')->withTrashed();
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id')->withTrashed();
    }
}
