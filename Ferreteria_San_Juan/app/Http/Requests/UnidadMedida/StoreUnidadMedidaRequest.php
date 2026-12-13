<?php

namespace App\Http\Requests\UnidadMedida;

use App\Models\UnidadMedida;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Registrar una unidad de medida. Nombre y abreviatura no se repiten (sin
 * importar mayúsculas, y también contra la papelera, para restaurarla).
 */
class StoreUnidadMedidaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['nombre', 'abreviatura'] as $campo) {
            if (is_string($this->$campo)) {
                $this->merge([$campo => trim(preg_replace('/\s+/u', ' ', $this->$campo))]);
            }
        }
    }

    /** La que se edita (se ignora al comprobar que no se repita). */
    protected function unidadId(): ?int
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unica = fn (string $campo, string $etiqueta) => function (string $atributo, mixed $valor, Closure $falla) use ($campo, $etiqueta) {
            $existente = UnidadMedida::withTrashed()->whereRaw("LOWER($campo) = ?", [mb_strtolower((string) $valor)])
                ->when($this->unidadId(), fn ($q, $id) => $q->whereKeyNot($id))->first();
            if ($existente) {
                $falla($existente->trashed()
                    ? "La unidad «{$existente->nombre}» ({$existente->abreviatura}) está en la papelera: restáurela."
                    : "Ya existe la unidad «{$existente->nombre}» con esa $etiqueta.");
            }
        };

        return [
            'nombre' => ['required', 'string', 'min:2', 'max:50', 'regex:'.UnidadMedida::REGEX_NOMBRE, $unica('nombre', 'nombre')],
            'abreviatura' => ['required', 'string', 'max:10', 'regex:'.UnidadMedida::REGEX_ABREVIATURA, $unica('abreviatura', 'abreviatura')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.regex' => 'El nombre lleva solo letras (ej. Metro, Galón, Metro cúbico).',
            'abreviatura.regex' => 'La abreviatura empieza con letra y no lleva espacios (ej. m, gal, m³, lb).',
        ];
    }
}
