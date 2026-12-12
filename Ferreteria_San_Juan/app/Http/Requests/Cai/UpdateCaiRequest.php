<?php

namespace App\Http\Requests\Cai;

/**
 * Editar un CAI: mismas reglas; ignora su propio código en el unique.
 * Lo que no se puede cambiar si ya tiene facturas lo decide CaiService.
 */
class UpdateCaiRequest extends StoreCaiRequest
{
    protected function caiId(): ?int
    {
        return (int) $this->route('cai');
    }
}
