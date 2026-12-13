<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Teléfono de una persona o de una empresa (exactamente uno: CHECK chk_telefonos_un_dueno).
 *   Telefono → Persona 0..1 (N:1)
 *   Telefono → Empresa 0..1 (N:1)
 */
class Telefono extends ModelBase
{
    protected $table = 'telefonos';

    /** Formato guardado: 8 dígitos con guion (ver normalizar). */
    public const REGEX = '/^\d{4}-\d{4}$/';

    public const MENSAJE = 'El teléfono debe tener 8 dígitos (ej. 2782-0000).';

    /** Máximo de teléfonos por persona o empresa en los formularios. */
    public const MAXIMO = 5;

    /** contacto: a quién se llama con ese número (solo teléfonos de proveedores, opcional). */
    protected $fillable = ['persona_id', 'empresa_id', 'numero', 'contacto'];

    /** «+504 9999 1111», «99991111» y «9999-1111» son el mismo número. Lo que no tenga 8 dígitos queda igual y no pasa REGEX. */
    public static function normalizar(string $numero): string
    {
        $numero = trim($numero);
        $digitos = preg_replace('/^\+?504(?=\d{8}$)/', '', preg_replace('/[\s-]+/', '', $numero));

        return preg_match('/^\d{8}$/', $digitos) ? substr($digitos, 0, 4).'-'.substr($digitos, 4) : $numero;
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
