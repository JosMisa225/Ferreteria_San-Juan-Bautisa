<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Cotización (encabezado) con sus líneas de detalle.
 *
 * Cardinalidades:
 *   Cotizacion → Cliente          exactamente 1 (N:1)
 *   Cotizacion → Empleado         exactamente 1 (N:1, quien la elaboró)
 *   Cotizacion → EstadoCotizacion exactamente 1 (N:1)
 *   Cotizacion 1 → DetalleCotizacion 1..N (al menos una línea, regla de la aplicación)
 *   Cotizacion 1 → Venta 0..1 (1:1, unique en ventas.cotizacion_id)
 *
 * El total no se guarda: es la suma de cantidad × precio_unitario de sus líneas.
 */
class Cotizacion extends ModelBase
{
    public const PENDIENTE = 'Pendiente';

    public const APROBADA = 'Aprobada';

    public const CONVERTIDA = 'Convertida';

    protected $table = 'cotizaciones';

    protected $fillable = [
        'codigo',
        'cliente_id',
        'empleado_id',
        'estado_cotizacion_id',
        'fecha',
        'fecha_vencimiento',
        'observacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'fecha_vencimiento' => 'date',
        ];
    }

    public function cliente(): BelongsTo
    {
        // withTrashed: una cotización histórica sigue mostrando a su cliente.
        return $this->belongsTo(Cliente::class, 'cliente_id')->withTrashed();
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id')->withTrashed();
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoCotizacion::class, 'estado_cotizacion_id')->withTrashed();
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCotizacion::class, 'cotizacion_id');
    }

    public function esPendiente(): bool
    {
        return $this->estado?->nombre === self::PENDIENTE;
    }

    /** Suma de las líneas cargadas (usar con detalles precargados). */
    public function calcularTotal(): float
    {
        return round($this->detalles->sum(fn ($d) => $d->subtotal()), 2);
    }

    /**
     * ISV que se sumará al venderla (config ferreteria.isv), sobre el subtotal
     * cotizado. La columna total guarda el subtotal, sin ISV.
     */
    public static function impuestoDe(float $subtotal): float
    {
        return round($subtotal * (float) config('ferreteria.isv'), 2);
    }

    /** Subtotal + ISV: lo que pagará el cliente si la compra. */
    public static function conIsv(float $subtotal): float
    {
        return round($subtotal + self::impuestoDe($subtotal), 2);
    }

    /** 1:1 — la venta en la que se convirtió (si ya se convirtió). */
    public function venta(): HasOne
    {
        return $this->hasOne(Venta::class, 'cotizacion_id');
    }

    /** Solo Pendiente o Aprobada se pueden convertir en venta. */
    public function sePuedeConvertir(): bool
    {
        return in_array($this->estado?->nombre, [self::PENDIENTE, self::APROBADA], true);
    }
}
