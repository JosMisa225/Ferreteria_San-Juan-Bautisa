<?php

namespace App\Http\Requests\Marca;

use App\Models\Marca;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar una marca de productos. El nombre es único sin distinguir
 * mayúsculas (también contra la papelera, para restaurarla en vez de repetirla).
 */
class StoreMarcaRequest extends FormRequest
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

    /** La que se edita (se ignora al comprobar que no se repita). */
    protected function marcaId(): ?int
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:100', 'regex:'.Marca::REGEX,
                function (string $atributo, mixed $valor, Closure $falla) {
                    $existente = Marca::withTrashed()->whereRaw('LOWER(nombre) = ?', [mb_strtolower((string) $valor)])
                        ->when($this->marcaId(), fn ($q, $id) => $q->whereKeyNot($id))->first();
                    if ($existente) {
                        $falla($existente->trashed()
                            ? "La marca «{$existente->nombre}» está en la papelera: restáurela."
                            : "La marca «{$existente->nombre}» ya está registrada.");
                    }
                },
            ],
            // Proveedores que la distribuyen (opcional). Sin el campo, no se tocan.
            'proveedores' => ['nullable', 'array'],
            'proveedores.*' => ['integer', 'distinct', Rule::exists('proveedores', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.regex' => 'El nombre de la marca debe llevar letras o números (ej. Truper, 3M).',
            'proveedores.*.exists' => 'Uno de los proveedores elegidos ya no existe.',
        ];
    }
}
