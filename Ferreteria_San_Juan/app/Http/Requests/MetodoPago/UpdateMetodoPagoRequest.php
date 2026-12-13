<?php

namespace App\Http\Requests\MetodoPago;

/**
 * Editar un método de pago: mismas reglas, sin chocar consigo mismo.
 * El servicio no deja renombrar «Efectivo».
 */
class UpdateMetodoPagoRequest extends StoreMetodoPagoRequest
{
    protected function metodoId(): ?int
    {
        return (int) $this->route('metodo');
    }
}
