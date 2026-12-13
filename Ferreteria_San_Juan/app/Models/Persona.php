<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Base compartida de clientes naturales, empleados y contactos de empresa.
 * Persona 1 → Empleado 0..1
 * Persona 1 → Cliente 0..1
 * Persona 1 → Telefono 0..N
 * Persona 1 → ContactoEmpresa 0..N (contacto de varias empresas)
 */
class Persona extends ModelBase
{
    protected $table = 'personas';

    /** Nombres y apellidos: letras, espacios, guion, punto y apóstrofo; sin números. */
    public const REGEX_NOMBRE = "/^\p{L}[\p{L}\p{M} .'’-]*$/u";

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

    public function telefonos(): HasMany
    {
        return $this->hasMany(Telefono::class, 'persona_id')->orderBy('id');
    }

    public function contactos(): HasMany
    {
        return $this->hasMany(ContactoEmpresa::class, 'persona_id');
    }

    public function nombreCompleto(): string
    {
        return trim($this->nombre.' '.$this->apellido);
    }
}
