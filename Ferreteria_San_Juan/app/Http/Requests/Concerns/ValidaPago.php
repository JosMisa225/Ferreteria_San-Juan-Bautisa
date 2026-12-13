<?php

namespace App\Http\Requests\Concerns;

use App\Models\MetodoPago;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Cobro de una venta (web y API): método de pago y, según el método,
 *  - Efectivo: monto_recibido (con cuánto paga el cliente; el servidor
 *    comprueba que alcance para el total y calcula el cambio);
 *  - Tarjeta o transferencia: referencia_pago (número del voucher o de la
 *    transferencia, para cuadrar la caja con el banco). Nunca datos de tarjeta.
 */
trait ValidaPago
{
    /** Quita espacios a la referencia: «  ab-12 » → «AB-12». */
    protected function prepararPago(): void
    {
        if (is_string($this->input('referencia_pago'))) {
            $this->merge(['referencia_pago' => mb_strtoupper(trim($this->input('referencia_pago')))]);
        }
    }

    /** @return array<string, mixed> */
    protected function reglasPago(): array
    {
        return [
            'metodo_pago_id' => ['required', 'integer', Rule::exists('metodos_pago', 'id')->whereNull('deleted_at')],
            'monto_recibido' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'referencia_pago' => ['nullable', 'string', 'min:4', 'max:60', 'regex:/^[A-Z0-9\-\/ ]+$/'],
        ];
    }

    /** Exige el dato que corresponde al método elegido. */
    protected function validarPago(Validator $validator): void
    {
        if ($validator->errors()->has('metodo_pago_id')) {
            return;
        }
        $metodo = MetodoPago::find($this->input('metodo_pago_id'));
        if (! $metodo) {
            return;
        }
        if ($metodo->esEfectivo() && blank($this->input('monto_recibido'))) {
            $validator->errors()->add('monto_recibido', 'Escriba con cuánto paga el cliente.');
        }
        if (! $metodo->esEfectivo() && blank($this->input('referencia_pago'))) {
            $validator->errors()->add('referencia_pago', 'Escriba el número de referencia del voucher o de la transferencia.');
        }
    }

    /** @return array<string, string> */
    protected function atributosPago(): array
    {
        return [
            'metodo_pago_id' => 'método de pago',
            'monto_recibido' => 'monto recibido',
            'referencia_pago' => 'referencia',
        ];
    }

    /** @return array<string, string> */
    protected function mensajesPago(): array
    {
        return [
            'referencia_pago.regex' => 'La referencia solo lleva letras, números, guiones y barras.',
        ];
    }
}
