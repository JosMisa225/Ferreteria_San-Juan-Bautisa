<?php

namespace App\Http\Requests\Direccion;

/**
 * Editar una dirección: el cliente no cambia (una dirección es de un solo
 * cliente; para otro cliente se registra una nueva).
 */
class UpdateDireccionRequest extends StoreDireccionRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->reglasDireccion();
    }
}
