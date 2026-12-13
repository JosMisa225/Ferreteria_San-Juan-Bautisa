<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Vehículo de reparto de la ferretería.
 * Vehiculo → ModeloVehiculo exactamente 1 (N:1); la marca y el tipo se obtienen del modelo.
 * Vehiculo 1 → Ruta 0..N
 */
class Vehiculo extends ModelBase
{
    /** Colores que se pueden elegir (lista cerrada: así se puede filtrar y no hay «blaco»). */
    public const COLORES = ['Blanco', 'Negro', 'Gris', 'Plateado', 'Rojo', 'Azul', 'Verde', 'Amarillo', 'Anaranjado', 'Café', 'Beige', 'Vino'];

    /** Primer año que se acepta; el último es el próximo año (los modelos del año siguiente se venden antes). */
    public const ANIO_MINIMO = 1950;

    protected $table = 'vehiculos';

    protected $fillable = ['modelo_vehiculo_id', 'placa', 'anio', 'color'];

    protected function casts(): array
    {
        return ['anio' => 'integer'];
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(ModeloVehiculo::class, 'modelo_vehiculo_id')->withTrashed();
    }

    public function rutas(): HasMany
    {
        return $this->hasMany(Ruta::class, 'vehiculo_id');
    }

    /** El tipo lo define el modelo. */
    public function tipoNombre(): ?string
    {
        return $this->modelo?->tipo?->nombre;
    }

    /** Texto en una línea: «Toyota Hilux 2020 · HAA1234». */
    public function descripcion(): string
    {
        return trim("{$this->modelo?->marca?->nombre} {$this->modelo?->nombre} {$this->anio}")." · {$this->placa}";
    }
}
