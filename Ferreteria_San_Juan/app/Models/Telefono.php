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

    /** Formato aceptado: 2782-0000, 9999 1111 o +504 9999-9999 (8 a 20 caracteres). */
    public const REGEX = '/^\+?[0-9][0-9 -]{6,18}[0-9]$/';

    /** Máximo de teléfonos por persona o empresa en los formularios. */
    public const MAXIMO = 5;

    protected $fillable = ['persona_id', 'empresa_id', 'numero'];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
