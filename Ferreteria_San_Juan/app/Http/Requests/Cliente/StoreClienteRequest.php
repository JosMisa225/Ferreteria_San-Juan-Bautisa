<?php

namespace App\Http\Requests\Cliente;

use App\Http\Requests\Concerns\ValidaTelefonos;
use App\Models\Cliente;
use App\Models\Persona;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear cliente. Según "tipo" se validan los datos de la persona (natural)
 * o de la empresa (jurídico). Web y API usan esta misma clase.
 */
class StoreClienteRequest extends FormRequest
{
    use ValidaTelefonos;

    protected function prepareForValidation(): void
    {
        $this->prepararTelefonos();
    }

    public function authorize(): bool
    {
        return true;
    }

    /** Tipo de cliente que se valida. */
    protected function tipo(): ?string
    {
        return $this->input('tipo');
    }

    /** Persona o empresa que se ignora en los unique (al editar). */
    protected function personaId(): ?int
    {
        return null;
    }

    protected function empresaId(): ?int
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reglas = [
            'tipo' => ['required', Rule::in([Cliente::NATURAL, Cliente::JURIDICO])],
        ];

        if ($this->tipo() === Cliente::NATURAL) {
            $reglas += [
                // DNI hondureño: 13 dígitos sin guiones. Obligatorio para clientes.
                'dni' => ['required', 'regex:/^\d{13}$/', Rule::unique('personas', 'dni')->ignore($this->personaId())],
                'rtn' => ['nullable', 'regex:/^\d{14}$/', Rule::unique('personas', 'rtn')->ignore($this->personaId())],
                'nombre' => ['required', 'string', 'max:100', 'regex:'.Persona::REGEX_NOMBRE],
                'apellido' => ['required', 'string', 'max:100', 'regex:'.Persona::REGEX_NOMBRE],
                'sexo' => ['nullable', 'in:M,F'],
                'correo' => ['nullable', 'email', 'max:150', Rule::unique('personas', 'correo')->ignore($this->personaId())],
            ];
        }

        if ($this->tipo() === Cliente::JURIDICO) {
            $reglas += [
                // RTN hondureño: 14 dígitos sin guiones.
                'razon_social' => ['required', 'string', 'max:150'],
                'rtn' => ['required', 'regex:/^\d{14}$/', Rule::unique('empresas', 'rtn')->ignore($this->empresaId())],
                'correo' => ['nullable', 'email', 'max:150'],
                'direccion' => ['nullable', 'string', 'max:255'],
            ];
        }

        // Teléfonos de la persona (natural) o de la empresa (jurídico).
        return $reglas + $this->reglasTelefonos();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tipo' => 'tipo de cliente',
            'dni' => 'DNI',
            'rtn' => 'RTN',
            'nombre' => 'nombre',
            'apellido' => 'apellido',
            'sexo' => 'sexo',
            'correo' => 'correo',
            'razon_social' => 'razón social',
            'direccion' => 'dirección',
        ] + $this->atributosTelefonos();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.regex' => 'El DNI debe tener 13 dígitos, sin guiones.',
            'rtn.regex' => 'El RTN debe tener 14 dígitos, sin guiones.',
            'nombre.regex' => 'El nombre solo admite letras.',
            'apellido.regex' => 'El apellido solo admite letras.',
            'dni.unique' => 'Ya existe una persona con este DNI.',
            'rtn.unique' => 'Ya existe un registro con este RTN.',
            'correo.unique' => 'Ya existe una persona con este correo.',
        ] + $this->mensajesTelefonos();
    }
}
