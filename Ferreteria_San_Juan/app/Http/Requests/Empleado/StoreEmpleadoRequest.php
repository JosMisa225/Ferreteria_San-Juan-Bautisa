<?php

namespace App\Http\Requests\Empleado;

use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Registrar un empleado (web y API): datos de la persona, cargo, fecha de
 * contratación y, si se pide, su cuenta de acceso (usuario, correo,
 * contraseña y rol). Si el DNI ya es de una persona registrada (por
 * ejemplo, un cliente), se reutiliza esa persona.
 */
class StoreEmpleadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $limpio = [];
        foreach (['dni', 'nombre', 'apellido', 'correo', 'usuario', 'email'] as $campo) {
            if (is_string($this->input($campo))) {
                $limpio[$campo] = trim($this->input($campo));
            }
        }
        foreach (['correo', 'email', 'usuario'] as $campo) {
            if (isset($limpio[$campo])) {
                $limpio[$campo] = mb_strtolower($limpio[$campo]);
            }
        }
        $this->merge($limpio + ['crear_cuenta' => $this->boolean('crear_cuenta')]);
    }

    /** Persona cuyo correo se puede repetir: la del DNI (crear) o la del empleado (editar). */
    protected function personaId(): ?int
    {
        return is_string($this->input('dni')) ? Persona::withTrashed()->where('dni', $this->input('dni'))->value('id') : null;
    }

    /** Cuenta existente del empleado (solo al editar). */
    protected function usuarioId(): ?int
    {
        return null;
    }

    /** ¿Se validan los datos de cuenta? */
    protected function conCuenta(): bool
    {
        return $this->boolean('crear_cuenta');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reglas = [
            // La persona puede existir (cliente o contacto): el servicio decide si se reutiliza.
            'dni' => ['required', 'regex:/^\d{13}$/'],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'sexo' => ['nullable', 'in:M,F'],
            'correo' => ['nullable', 'email', 'max:150', Rule::unique('personas', 'correo')->ignore($this->personaId())],
            'cargo_id' => ['required', 'integer', Rule::exists('cargos', 'id')->whereNull('deleted_at')],
            'fecha_contratacion' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'crear_cuenta' => ['boolean'],
        ];

        if ($this->conCuenta()) {
            $reglas += [
                'usuario' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/',
                    Rule::unique(User::class, 'name')->ignore($this->usuarioId())],
                'email' => ['required', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($this->usuarioId())],
                'rol_id' => ['required', 'integer', Rule::exists('roles', 'id')->whereNull('deleted_at')],
                'password' => $this->reglasPassword(),
            ];
        }

        return $reglas;
    }

    /** @return list<mixed> */
    protected function reglasPassword(): array
    {
        return ['required', 'confirmed', Password::min(8)->letters()->numbers()];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'dni' => 'DNI',
            'correo' => 'correo personal',
            'cargo_id' => 'cargo',
            'fecha_contratacion' => 'fecha de contratación',
            'usuario' => 'nombre de usuario',
            'email' => 'correo de acceso',
            'rol_id' => 'rol',
            'password' => 'contraseña',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.regex' => 'El DNI debe tener 13 dígitos, sin guiones.',
            'usuario.regex' => 'El usuario solo admite minúsculas, números, punto, guion y guion bajo.',
            'fecha_contratacion.before_or_equal' => 'La fecha de contratación no puede ser futura.',
        ];
    }
}
