<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Base compartida de clientes naturales, empleados y contactos de empresa.
 * Persona 1 → Empleado 0..1
 * Persona 1 → Cliente 0..1
 */
class Persona extends ModelBase
{
    protected $table = 'personas';

    protected $fillable = ['dni', 'rtn', 'nombre', 'apellido', 'sexo', 'correo'];

    /** Devuelve el Empleado o null. */
    public function empleado(): HasOne
    {
        return $this->hasOne(Empleado::class, 'persona_id');
    }

    /** Devuelve el Cliente o null. */
    public function cliente(): HasOne
    {
        return $this->hasOne(Cliente::class, 'persona_id');
    }
}
