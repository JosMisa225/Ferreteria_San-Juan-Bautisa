<?php

namespace App\Http\Requests\Inventario;

/**
 * Editar un ajuste manual: solo el motivo. Producto, tipo y cantidad ya
 * cambiaron la existencia; para corregirlos se elimina el ajuste y se registra otro.
 */
class UpdateAjusteRequest extends StoreAjusteRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'observacion' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }
}
