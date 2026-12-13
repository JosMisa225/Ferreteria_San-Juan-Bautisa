<?php

namespace App\Http\Requests\Categoria;

/**
 * Editar una categoría: mismas reglas, sin chocar consigo misma.
 * Si ya tiene productos, el servicio no deja cambiar el prefijo.
 */
class UpdateCategoriaRequest extends StoreCategoriaRequest
{
    protected function categoriaId(): ?int
    {
        return (int) $this->route('categoria');
    }
}
