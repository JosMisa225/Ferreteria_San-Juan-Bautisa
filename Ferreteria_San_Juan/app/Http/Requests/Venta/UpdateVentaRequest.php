<?php

namespace App\Http\Requests\Venta;

use App\Http\Requests\Concerns\ValidaPago;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Editar una venta: solo se corrige el cobro (método, monto recibido o
 * referencia). Los productos y montos no cambian.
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
        return $this->reglasPago();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->atributosPago();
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
