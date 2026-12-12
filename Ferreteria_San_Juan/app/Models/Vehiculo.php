<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Vehículo de reparto de la ferretería.
 * Vehiculo → TipoVehiculo exactamente 1 (N:1)
 * Vehiculo → ModeloVehiculo exactamente 1 (N:1); la marca se obtiene del modelo.
 * Vehiculo 1 → Ruta 0..N
 */
class Vehiculo extends ModelBase
{
    protected $table = 'vehiculos';

    protected $fillable = ['tipo_vehiculo_id', 'modelo_vehiculo_id', 'placa', 'anio', 'color'];

    protected function casts(): array
    {
        return ['anio' => 'integer'];
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoVehiculo::class, 'tipo_vehiculo_id')->withTrashed();
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(ModeloVehiculo::class, 'modelo_vehiculo_id')->withTrashed();
    }

    public function rutas(): HasMany
    {
        return $this->hasMany(Ruta::class, 'vehiculo_id');
    }

    /** Texto en una línea: «Toyota Hilux 2020 · HAA1234». */
    public function descripcion(): string
    {
        return trim("{$this->modelo?->marca?->nombre} {$this->modelo?->nombre} {$this->anio}")." · {$this->placa}";
    }
}
