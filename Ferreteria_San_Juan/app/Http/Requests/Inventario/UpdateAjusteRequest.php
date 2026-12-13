<?php

namespace App\Http\Requests\Inventario;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Editar un ajuste manual: solo el texto del motivo. Producto y cantidad ya
 * cambiaron la existencia; para corregirlos se elimina el ajuste y se registra otro.
 */
class UpdateAjusteRequest extends FormRequest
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
            'observacion' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['observacion' => 'motivo'];
    }
}
