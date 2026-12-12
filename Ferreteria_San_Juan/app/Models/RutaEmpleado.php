<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entidad de asociación auditada entre Ruta y Empleado, con el rol que cumple.
 * RutaEmpleado → Ruta, Empleado y RolRuta exactamente 1 (N:1)
 * unique(ruta_id, empleado_id): un empleado participa una vez por ruta.
 */
class RutaEmpleado extends ModelBase
{
    protected $table = 'ruta_empleados';

    protected $fillable = ['ruta_id', 'empleado_id', 'rol_ruta_id'];

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id')->withTrashed();
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(RolRuta::class, 'rol_ruta_id')->withTrashed();
    }

    public function nombreEmpleado(): string
    {
        return trim("{$this->empleado?->persona?->nombre} {$this->empleado?->persona?->apellido}");
    }
}
