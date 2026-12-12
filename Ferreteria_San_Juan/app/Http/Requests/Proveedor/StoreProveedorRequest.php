<?php

namespace App\Http\Requests\Proveedor;

use App\Models\Telefono;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar un proveedor: datos de su empresa y sus teléfonos.
 * Si el RTN ya es de una empresa registrada (p. ej. un cliente jurídico),
 * ProveedorService reutiliza esa empresa en lugar de duplicarla.
 */
class StoreProveedorRequest extends FormRequest
{
    /** @deprecated usar Telefono::REGEX */
    public const REGEX_TELEFONO = Telefono::REGEX;

    public function authorize(): bool
    {
        return true;
    }

    /** Quita los teléfonos vacíos del formulario y limpia espacios. */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('telefonos'))) {
            $this->merge([
                'telefonos' => array_values(array_filter(
                    array_map(fn ($t) => is_string($t) ? preg_replace('/\s+/', ' ', trim($t)) : $t, $this->input('telefonos')),
                    fn ($t) => $t !== '' && $t !== null,
                )),
            ]);
        }
    }

    /** Empresa que se ignora en el unique del RTN (al editar). */
    protected function empresaId(): ?int
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rtn = ['required', 'regex:/^\d{14}$/'];
        if ($this->empresaId()) {
            $rtn[] = Rule::unique('empresas', 'rtn')->ignore($this->empresaId());
        }

        return [
            'razon_social' => ['required', 'string', 'max:150'],
            'rtn' => $rtn,
            'correo' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefonos' => ['nullable', 'array', 'max:5'],
            'telefonos.*' => ['string', 'regex:'.self::REGEX_TELEFONO, 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'razon_social' => 'razón social',
            'rtn' => 'RTN',
            'correo' => 'correo',
            'direccion' => 'dirección',
            'telefonos' => 'teléfonos',
            'telefonos.*' => 'teléfono',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rtn.regex' => 'El RTN debe tener 14 dígitos, sin guiones.',
            'rtn.unique' => 'Ya existe otra empresa con este RTN.',
            'telefonos.*.regex' => 'Teléfono no válido (ej. 2782-0000 o +504 9999-9999).',
            'telefonos.*.distinct' => 'El teléfono está repetido.',
        ];
    }
}
