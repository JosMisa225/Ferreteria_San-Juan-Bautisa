<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Empleado de la ferretería.
 * Empleado → Persona exactamente 1 (persona_id unique: 1:1)
 * Empleado → Cargo exactamente 1 (cargo_id repetible: N:1)
 * Empleado 1 → Usuario 0..1 (la cuenta de acceso; users.empleado_id unique)
 * Empleado 1 → Cotización, Venta, Compra, Pedido 0..N
 * Empleado 1 → RutaEmpleado 0..N (su participación en rutas de reparto)
 */
class Empleado extends ModelBase
{
    protected $table = 'empleados';

    protected $fillable = ['persona_id', 'cargo_id', 'fecha_contratacion'];

    protected function casts(): array
    {
        return [
            'fecha_contratacion' => 'date',
        ];
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id')->withTrashed();
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class, 'cargo_id')->withTrashed();
    }

    public function cotizaciones(): HasMany
    {
        return $this->hasMany(Cotizacion::class, 'empleado_id');
    }

    /** Cuenta de acceso del empleado, o null si no tiene. */
    public function usuario(): HasOne
    {
        return $this->hasOne(User::class, 'empleado_id');
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'empleado_id');
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'empleado_id');
    }

    public function participacionesRuta(): HasMany
    {
        return $this->hasMany(RutaEmpleado::class, 'empleado_id');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'empleado_id');
    }
}
