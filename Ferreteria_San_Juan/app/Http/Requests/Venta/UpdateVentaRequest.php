<?php

namespace App\Http\Requests\Venta;

use App\Http\Requests\Concerns\ValidaPago;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Editar una venta: se corrige el cobro (método, monto recibido o
 * referencia) y la observación. Los productos y montos no cambian: ya
 * movieron el inventario y la factura se emitió con su correlativo.
 */
class UpdateVentaRequest extends FormRequest
{
    use ValidaPago;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepararPago();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->reglasPago(),
            'observacion' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...$this->atributosPago(), 'observacion' => 'observación'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->mensajesPago();
    }

    /** @return array<int, \Closure> */
    public function after(): array
    {
        return [fn ($validator) => $this->validarPago($validator)];
    }
}
