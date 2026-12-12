<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Compra a un proveedor (entrada de mercadería) con sus líneas.
 *
 * Cardinalidades:
 *   Compra → Proveedor exactamente 1 (N:1)
 *   Compra → Empleado  exactamente 1 (N:1, quien recibió la mercadería)
 *   Compra 1 → DetalleCompra 1..N (mínimo una línea, regla de la aplicación)
 *   Compra 1 → MovimientoInventario 0..N (entradas y reversiones)
 * unique(proveedor_id, numero_factura_proveedor): una factura del proveedor se registra una vez.
 *
 * El total no se guarda: es la suma de cantidad × costo_unitario.
 */
class Compra extends ModelBase
{
    protected $table = 'compras';

    protected $fillable = [
        'proveedor_id',
        'empleado_id',
        'numero_factura_proveedor',
        'fecha',
        'observacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id')->withTrashed();
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id')->withTrashed();
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCompra::class, 'compra_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'compra_id');
    }

    /** Suma de las líneas cargadas (usar con detalles precargados). */
    public function calcularTotal(): float
    {
        return round($this->detalles->sum(fn ($d) => $d->subtotal()), 2);
    }
}
