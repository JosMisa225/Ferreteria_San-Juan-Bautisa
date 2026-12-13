<?php

namespace App\Http\Requests\UnidadMedida;

/**
 * Editar una unidad de medida: mismas reglas, sin chocar consigo misma.
 */
class UpdateUnidadMedidaRequest extends StoreUnidadMedidaRequest
{
    protected function unidadId(): ?int
    {
        return (int) $this->route('unidad');
    }
}
