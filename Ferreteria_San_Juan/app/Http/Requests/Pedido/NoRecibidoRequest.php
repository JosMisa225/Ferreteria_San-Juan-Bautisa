<?php

namespace App\Http\Requests\Pedido;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Marcar un pedido como no recibido: llegaron y nadie lo recibió.
 * La observación (por qué) es opcional.
 */
class NoRecibidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->observacion)) {
            $limpio = trim(preg_replace('/\s+/u', ' ', $this->observacion));
            $this->merge(['observacion' => $limpio === '' ? null : $limpio]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['observacion' => ['nullable', 'string', 'max:255']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['observacion' => 'observación'];
    }
}
