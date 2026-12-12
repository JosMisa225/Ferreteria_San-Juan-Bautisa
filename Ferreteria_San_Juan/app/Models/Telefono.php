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
