<?php

namespace App\Http\Requests\Cliente;

use App\Models\Cliente;

/**
 * Editar cliente. El tipo no cambia: se toma del cliente guardado
 * y los unique ignoran a su propia persona o empresa.
 */
class UpdateClienteRequest extends StoreClienteRequest
{
    private ?Cliente $cliente = null;

    private function cliente(): Cliente
    {
        return $this->cliente ??= Cliente::findOrFail((int) $this->route('cliente'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['tipo' => $this->cliente()->tipo()]);
        $this->prepararTelefonos();
    }

    protected function tipo(): ?string
    {
        return $this->cliente()->tipo();
    }

    protected function personaId(): ?int
    {
        return $this->cliente()->persona_id;
    }

    protected function empresaId(): ?int
    {
        return $this->cliente()->empresa_id;
    }

    protected function registrado(): bool
    {
        return false;
    }
}
