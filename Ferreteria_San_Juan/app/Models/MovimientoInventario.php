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
 *   MovimientoInventario → Pedido 0..1 (N:1)
 * Los ajustes manuales (sin origen) se editan (motivo) y se eliminan desde el kardex;
 * los movimientos de compras, ventas y pedidos solo los cambian esos módulos.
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

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id')->withTrashed();
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id')->withTrashed();
    }

    /** Ajuste manual: tipo de ajuste y sin compra, venta ni pedido. */
    public function esAjusteManual(): bool
    {
        return $this->compra_id === null && $this->venta_id === null && $this->pedido_id === null
            && in_array($this->tipo?->nombre, TipoMovimiento::AJUSTES, true);
    }

    /** Cantidad con signo: positiva si suma a la existencia, negativa si resta. */
    public function cantidadConSigno(): float
    {
        return ($this->tipo?->esEntrada() ? 1 : -1) * (float) $this->cantidad;
    }

    /** Texto del origen para listados: «Compra #3», «Venta #12» o «Ajuste manual». */
    public function origen(): string
    {
        return match (true) {
            $this->compra_id !== null => "Compra #{$this->compra_id}",
            $this->venta_id !== null => "Venta #{$this->venta_id}",
            $this->pedido_id !== null => "Pedido #{$this->pedido_id}",
            default => 'Ajuste manual',
        };
    }
}
