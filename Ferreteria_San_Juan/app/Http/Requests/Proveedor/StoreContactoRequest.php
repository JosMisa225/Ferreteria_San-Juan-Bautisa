<?php

namespace App\Http\Requests\Proveedor;

use App\Models\Persona;
use App\Models\Telefono;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Agregar un contacto (persona con cargo) a la empresa de un proveedor.
 * El DNI es opcional para contactos; si se envía y ya existe esa persona
 * (p. ej. un cliente), se reutiliza en lugar de duplicarla.
 */
class StoreContactoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('telefono'))) {
            $this->merge(['telefono' => Telefono::normalizar($this->input('telefono'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cargo_contacto_id' => ['required', 'integer', Rule::exists('cargos_contacto', 'id')->whereNull('deleted_at')],
            'dni' => ['nullable', 'regex:/^\d{13}$/'],
            'nombre' => ['required_without:dni', 'nullable', 'string', 'max:100', 'regex:'.Persona::REGEX_NOMBRE],
            'apellido' => ['required_without:dni', 'nullable', 'string', 'max:100', 'regex:'.Persona::REGEX_NOMBRE],
            'correo' => ['nullable', 'email', 'max:150'],
            // Un contacto sin teléfono ni correo no sirve. Con DNI, la persona puede tenerlos ya: lo comprueba el servicio.
            'telefono' => ['required_without_all:correo,dni', 'nullable', 'string', 'regex:'.Telefono::REGEX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cargo_contacto_id' => 'cargo',
            'dni' => 'DNI',
            'nombre' => 'nombre',
            'apellido' => 'apellido',
            'correo' => 'correo',
            'telefono' => 'teléfono',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.regex' => 'El DNI debe tener 13 dígitos, sin guiones.',
            'nombre.regex' => 'El nombre solo admite letras.',
            'apellido.regex' => 'El apellido solo admite letras.',
            'telefono.required_without_all' => 'Escriba un teléfono o un correo para poder contactarle.',
            'telefono.regex' => Telefono::MENSAJE,
        ];
    }
}
