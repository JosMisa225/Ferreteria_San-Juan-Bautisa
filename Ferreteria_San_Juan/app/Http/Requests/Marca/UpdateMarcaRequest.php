<?php

namespace App\Http\Requests\Marca;

/**
 * Renombrar una marca: mismas reglas, sin chocar consigo misma.
 */
class UpdateMarcaRequest extends StoreMarcaRequest
{
    protected function marcaId(): ?int
    {
        return (int) $this->route('marca');
    }
}
