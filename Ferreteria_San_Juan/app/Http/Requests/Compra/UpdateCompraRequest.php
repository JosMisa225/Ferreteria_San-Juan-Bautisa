<?php

namespace App\Http\Requests\Compra;

use App\Models\Compra;

/**
 * Editar una compra: solo el encabezado (factura del proveedor, fecha y
 * observación). El proveedor y las líneas quedan fijos porque ya movieron
 * el inventario; para corregirlos se elimina la compra y se registra de nuevo.
 */
class UpdateCompraRequest extends StoreCompraRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $compra = Compra::findOrFail($this->route('compra'));

        return $this->reglasEncabezado($compra->proveedor_id, $compra->id);
    }
}
