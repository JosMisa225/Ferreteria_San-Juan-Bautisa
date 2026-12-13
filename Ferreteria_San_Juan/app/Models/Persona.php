<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Base compartida de clientes naturales y empleados.
 * Persona 1 → Empleado 0..1
 * Persona 1 → Cliente 0..1
 * Persona 1 → Telefono 0..N
 */
class Persona extends ModelBase
{
    protected $table = 'personas';

    /** Nombres y apellidos: letras, espacios, guion, punto y apóstrofo; sin números. */
    public const REGEX_NOMBRE = "/^\p{L}[\p{L}\p{M} .'’-]*$/u";

    /** Edad mínima de clientes y empleados: el DNI hondureño se emite a los 18. */
    public const EDAD_MINIMA = 18;

    /** Campos de nombre en el orden en que se escriben. */
    public const CAMPOS_NOMBRE = ['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido'];

    protected $fillable = [
        'dni', 'rtn', 'primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido',
        'fecha_nacimiento', 'sexo', 'correo',
    ];

    protected function casts(): array
    {
        return ['fecha_nacimiento' => 'date'];
    }

    /** «José Luis»: primer y segundo nombre (el segundo puede faltar). */
    protected function nombres(): Attribute
    {
        return Attribute::get(fn () => trim($this->primer_nombre.' '.$this->segundo_nombre));
    }

    /** «Mejía Cruz»: primer y segundo apellido. */
    protected function apellidos(): Attribute
    {
        return Attribute::get(fn () => trim($this->primer_apellido.' '.$this->segundo_apellido));
    }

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

    public function nombreCompleto(): string
    {
        return trim($this->nombres.' '.$this->apellidos);
    }
}
