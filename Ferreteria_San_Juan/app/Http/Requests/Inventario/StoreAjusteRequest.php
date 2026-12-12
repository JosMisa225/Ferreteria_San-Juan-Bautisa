<?php

namespace App\Http\Requests\Inventario;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar un ajuste manual de inventario (web y API): conteo físico,
 * merma, producto dañado, existencia inicial... El motivo es obligatorio.
 * El empleado y la fecha los pone el servidor.
 */
class StoreAjusteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('observacion'))) {
            $this->merge(['observacion' => trim($this->input('observacion'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'producto_id' => ['required', 'integer', Rule::exists('productos', 'id')->whereNull('deleted_at')],
            // entrada = Ajuste positivo (suma); salida = Ajuste negativo (resta).
            'sentido' => ['required', 'in:entrada,salida'],
            'cantidad' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'observacion' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'producto_id' => 'producto',
            'sentido' => 'tipo de ajuste',
            'cantidad' => 'cantidad',
            'observacion' => 'motivo',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sentido.in' => 'El tipo de ajuste debe ser entrada (suma) o salida (resta).',
        ];
    }
}
