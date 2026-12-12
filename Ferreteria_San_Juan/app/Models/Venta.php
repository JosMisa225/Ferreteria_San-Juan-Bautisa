<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Venta de mostrador (POS) con sus líneas.
 *
 * Cardinalidades:
 *   Venta → Cliente      0..1 (null = consumidor final)
 *   Venta → Empleado     exactamente 1 (quien vendió)
 *   Venta → MetodoPago   exactamente 1
 *   Venta → EstadoVenta  exactamente 1 (Pagada / Anulada)
 *   Venta → Cotizacion   0..1 (1:1, unique: una cotización se convierte una sola vez)
 *   Venta 1 → DetalleVenta 1..N (mínimo una línea, regla de la aplicación)
 *   Venta 1 → Factura 0..1 (1:1, sin factura si no había CAI vigente)
 *   Venta 1 → Pedido 0..N (una venta puede entregarse en varios pedidos)
 *   Venta 1 → MovimientoInventario 0..N (salidas y devoluciones)
 *
 * subtotal, impuesto y total se guardan ("congelados") al vender:
 * no cambian aunque después cambie el precio de los productos.
 */
class Venta extends ModelBase
{
    public const PAGADA = 'Pagada';

    public const ANULADA = 'Anulada';

    protected $table = 'ventas';

    protected $fillable = [
        'cliente_id',
        'empleado_id',
        'metodo_pago_id',
        'estado_venta_id',
        'cotizacion_id',
        'fecha',
        'subtotal',
        'impuesto',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
            'subtotal' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withTrashed();
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id')->withTrashed();
    }

    public function metodoPago(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class, 'metodo_pago_id')->withTrashed();
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoVenta::class, 'estado_venta_id')->withTrashed();
    }

    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id')->withTrashed();
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'venta_id');
    }

    public function factura(): HasOne
    {
        return $this->hasOne(Factura::class, 'venta_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'venta_id');
    }

    public function estaPagada(): bool
    {
        return $this->estado?->nombre === self::PAGADA;
    }

    public function nombreCliente(): string
    {
        return $this->cliente?->nombreMostrar() ?? 'Consumidor final';
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'venta_id');
    }
}
