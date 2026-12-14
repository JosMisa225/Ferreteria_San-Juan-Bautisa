<?php

namespace App\Http\Requests\Direccion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar una dirección de entrega de un cliente activo (web y API).
 */
class StoreDireccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $limpio = [];
        foreach (['direccion', 'referencia', 'ciudad'] as $campo) {
            if (is_string($this->input($campo))) {
                $limpio[$campo] = preg_replace('/\s+/', ' ', trim($this->input($campo)));
            }
        }
        $this->merge($limpio);
    }

    /**
     * @return array<string, mixed>
     */
    protected function reglasDireccion(): array
    {
        return [
            // Deben llevar palabras: «12345» o «....» no orientan a quien entrega.
            'direccion' => ['required', 'string', 'min:5', 'max:255', 'regex:/\p{L}/u'],
            'referencia' => ['nullable', 'string', 'min:3', 'max:255', 'regex:/\p{L}/u'],
            'ciudad' => ['required', 'string', 'min:3', 'max:100', "regex:/^[\p{L} .'-]+$/u"],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', Rule::exists('clientes', 'id')->whereNull('deleted_at')],
        ] + $this->reglasDireccion();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cliente_id' => 'cliente',
            'direccion' => 'dirección',
            'referencia' => 'referencia',
            'ciudad' => 'ciudad',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'direccion.regex' => 'Escriba la dirección con palabras (barrio, calle, número de casa).',
            'referencia.regex' => 'La referencia debe llevar palabras (ej. frente a la escuela).',
            'ciudad.regex' => 'La ciudad solo admite letras.',
        ];
    }
}
