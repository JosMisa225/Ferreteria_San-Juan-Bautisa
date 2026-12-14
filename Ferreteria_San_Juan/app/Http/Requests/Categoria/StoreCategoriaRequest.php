<?php

namespace App\Http\Requests\Categoria;

use App\Models\Categoria;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar una categoría de productos. Nombre y prefijo son únicos (también
 * contra la papelera, para restaurarla en vez de repetirla). El prefijo es
 * opcional: sin él se toma del nombre (Fontanería → FO).
 */
class StoreCategoriaRequest extends FormRequest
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
        if (is_string($this->prefijo)) {
            $prefijo = strtoupper(trim($this->prefijo));
            $this->merge(['prefijo' => $prefijo === '' ? null : $prefijo]);
        }
    }

    /** La que se edita (se ignora al comprobar que no se repita). */
    protected function categoriaId(): ?int
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unica = fn (string $campo, string $etiqueta) => function (string $atributo, mixed $valor, Closure $falla) use ($campo, $etiqueta) {
            $existente = Categoria::withTrashed()->whereRaw("LOWER($campo) = ?", [mb_strtolower((string) $valor)])
                ->when($this->categoriaId(), fn ($q, $id) => $q->whereKeyNot($id))->first();
            if ($existente) {
                $falla($existente->trashed()
                    ? "La categoría «{$existente->nombre}» está en la papelera."
                    : ucfirst("el $etiqueta ya está registrado."));
            }
        };

        return [
            'nombre' => ['required', 'string', 'min:3', 'max:100', 'regex:'.Categoria::REGEX, $unica('nombre', 'nombre')],
            'prefijo' => ['nullable', 'string', 'regex:/^[A-Z][A-Z0-9]{1,3}$/', $unica('prefijo', 'prefijo')],
            // Proveedores que la surten (misma relación que se marca desde cada proveedor). Sin el campo, no cambia.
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
            'nombre.regex' => 'El nombre de la categoría debe llevar letras (ej. Fontanería, Pintura).',
            'prefijo.regex' => 'El prefijo lleva de 2 a 4 letras o números y empieza con letra (ej. FO, PIN).',
            'proveedores.*.exists' => 'Uno de los proveedores elegidos ya no existe.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['prefijo' => 'prefijo del código'];
    }
}
