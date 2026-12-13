<?php

namespace App\Http\Requests\MetodoPago;

use App\Models\MetodoPago;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Registrar un método de pago. El nombre no se repite (sin importar
 * mayúsculas, y también contra la papelera, para restaurarlo).
 */
class StoreMetodoPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->nombre)) {
            $this->merge(['nombre' => trim(preg_replace('/\s+/u', ' ', $this->nombre))]);
        }
    }

    /** El que se edita (se ignora al comprobar que no se repita). */
    protected function metodoId(): ?int
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unico = function (string $atributo, mixed $valor, Closure $falla) {
            $existente = MetodoPago::withTrashed()->whereRaw('LOWER(nombre) = ?', [mb_strtolower((string) $valor)])
                ->when($this->metodoId(), fn ($q, $id) => $q->whereKeyNot($id))->first();
            if ($existente) {
                $falla($existente->trashed()
                    ? "El método «{$existente->nombre}» está en la papelera: restáurelo."
                    : "Ya existe el método «{$existente->nombre}».");
            }
        };

        return [
            'nombre' => ['required', 'string', 'min:3', 'max:50', 'regex:'.MetodoPago::REGEX, $unico],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.regex' => 'El nombre empieza con letra (ej. Tarjeta de crédito, Depósito bancario).',
        ];
    }
}
