<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entidad de asociación Empresa N:M Persona, con el cargo del contacto.
 * Es una tabla con auditoría y SoftDeletes (no un pivote simple), por eso
 * tiene su propio modelo en lugar de belongsToMany.
 *   ContactoEmpresa → Empresa       exactamente 1
 *   ContactoEmpresa → Persona       exactamente 1
 *   ContactoEmpresa → CargoContacto exactamente 1
 * unique(empresa_id, persona_id): una persona es contacto de una empresa una sola vez.
 */
class ContactoEmpresa extends ModelBase
{
    protected $table = 'contactos_empresa';

    protected $fillable = ['empresa_id', 'persona_id', 'cargo_contacto_id'];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id')->withTrashed();
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(CargoContacto::class, 'cargo_contacto_id')->withTrashed();
    }
}
