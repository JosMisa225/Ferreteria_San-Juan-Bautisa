<?php

namespace App\Http\Requests\Pedido;

use App\Models\Pedido;

/**
 * Editar un pedido recibido: mismas reglas, pero la venta que entrega no cambia.
 */
class UpdatePedidoRequest extends StorePedidoRequest
{
    private ?bool $mostrador = null;

    protected function esDeMostrador(): bool
    {
        return $this->mostrador ??= (bool) Pedido::with('canal')->find($this->route('pedido'))?->esDeMostrador();
    }

    public function rules(): array
    {
        return ['venta_id' => ['exclude']] + parent::rules();
    }
}
