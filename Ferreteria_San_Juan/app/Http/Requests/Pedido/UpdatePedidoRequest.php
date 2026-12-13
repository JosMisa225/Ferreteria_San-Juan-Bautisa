<?php

namespace App\Http\Requests\Pedido;

use App\Models\Pedido;

/**
 * Editar un pedido recibido: mismas reglas, pero la venta que entrega no cambia.
 */
class UpdatePedidoRequest extends StorePedidoRequest
{
    private ?Pedido $pedido = null;

    private function pedido(): ?Pedido
    {
        return $this->pedido ??= Pedido::with('canal')->find($this->route('pedido'));
    }

    protected function esDeMostrador(): bool
    {
        return (bool) $this->pedido()?->esDeMostrador();
    }

    /** Un pedido atrasado se puede editar sin cambiarle la fecha. */
    protected function reglaFechaFutura(): array
    {
        $actual = $this->pedido()?->fecha_entrega_estimada?->format('Y-m-d\TH:i');

        return $actual !== null && $this->input('fecha_entrega_estimada') === $actual ? [] : parent::reglaFechaFutura();
    }

    public function rules(): array
    {
        return ['venta_id' => ['exclude']] + parent::rules();
    }
}
