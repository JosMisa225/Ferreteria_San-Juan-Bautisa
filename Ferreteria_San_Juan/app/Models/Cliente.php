<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cliente de la ferretería: natural (Persona) o jurídico (Empresa), nunca ambos.
 *
 * Cardinalidades:
 *   Cliente → Persona  0..1 (persona_id unique: una persona es cliente como máximo una vez)
 *   Cliente → Empresa  0..1 (empresa_id unique)
 *   Exactamente uno de los dos (CHECK chk_clientes_un_tipo en MySQL/MariaDB).
 *   Cliente 1 → DireccionCliente 0..N
 *   Cliente 1 → Cotizacion 0..N
 *   Cliente 1 → Venta 0..N
 *   Cliente 1 → Pedido 0..N
 */
class Cliente extends ModelBase
{
    public const NATURAL = 'natural';

    public const JURIDICO = 'juridico';

    protected $table = 'clientes';

    protected $fillable = ['persona_id', 'empresa_id'];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function direcciones(): HasMany
    {
        return $this->hasMany(DireccionCliente::class, 'cliente_id');
    }

    public function cotizaciones(): HasMany
    {
        return $this->hasMany(Cotizacion::class, 'cliente_id');
    }

    public function tipo(): string
    {
        return $this->persona_id !== null ? self::NATURAL : self::JURIDICO;
    }

    /** Nombre para mostrar: "Nombre Apellido" o razón social. */
    public function nombreMostrar(): string
    {
        return $this->persona
            ? trim($this->persona->nombre.' '.$this->persona->apellido)
            : ($this->empresa?->razon_social ?? '—');
    }

    /** Documento principal: DNI de la persona o RTN de la empresa. */
    public function documento(): ?string
    {
        return $this->persona ? $this->persona->dni : $this->empresa?->rtn;
    }

    public function correo(): ?string
    {
        return $this->persona ? $this->persona->correo : $this->empresa?->correo;
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'cliente_id');
    }

    /**
     * Números de teléfono del cliente: los de su persona (natural) o los de
     * su empresa (jurídico). Si la empresa también es proveedor, los comparte.
     *
     * @return list<string>
     */
    public function numerosTelefono(): array
    {
        return ($this->persona ?? $this->empresa)?->telefonos->pluck('numero')->all() ?? [];
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'cliente_id');
    }
}
