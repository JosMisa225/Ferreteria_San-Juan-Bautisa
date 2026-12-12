<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cotización (encabezado) con sus líneas de detalle.
 *
 * Cardinalidades:
 *   Cotizacion → Cliente          exactamente 1 (N:1)
 *   Cotizacion → Empleado         exactamente 1 (N:1, quien la elaboró)
 *   Cotizacion → EstadoCotizacion exactamente 1 (N:1)
 *   Cotizacion 1 → DetalleCotizacion 1..N (al menos una línea, regla de la aplicación)
 *
 * El total no se guarda: es la suma de cantidad × precio_unitario de sus líneas.
 */
class Cotizacion extends ModelBase
{
    public const PENDIENTE = 'Pendiente';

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
}
