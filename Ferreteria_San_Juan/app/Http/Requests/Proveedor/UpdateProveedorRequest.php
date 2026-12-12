<?php

namespace App\Http\Requests\Proveedor;

use App\Models\Proveedor;

/**
 * Editar un proveedor: mismas reglas; el RTN no puede ser de otra empresa.
 */
class UpdateProveedorRequest extends StoreProveedorRequest
{
    protected function empresaId(): ?int
    {
        return Proveedor::findOrFail((int) $this->route('proveedor'))->empresa_id;
    }
}
