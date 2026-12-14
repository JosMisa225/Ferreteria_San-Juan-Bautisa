<?php

namespace App\Http\Requests\Empleado;

use App\Http\Requests\Concerns\ValidaNombrePersona;
use App\Models\Cargo;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use App\Rules\CorreoDisponible;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Registrar un empleado (web y API): datos de la persona, cargo, fecha de
 * contratación y, si el cargo da acceso al sistema, su cuenta (obligatoria: usuario, correo y
 * contraseña). El rol no se elige: sale del cargo (config/permisos.php,
 * rol_por_cargo); los cargos sin rol (Vendedor, Ayudante) no tienen cuenta. Si el DNI ya es de una persona registrada (por
 * ejemplo, un cliente), hay que confirmarlo enviando ese mismo DNI en
 * confirmar_dni: se reutiliza la persona sin cambiar sus datos.
 */
class StoreEmpleadoRequest extends FormRequest
{
    use ValidaNombrePersona;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $limpio = [];
        $this->prepararNombre();
        foreach (['dni', 'correo', 'usuario', 'email'] as $campo) {
            if (is_string($this->input($campo))) {
                $limpio[$campo] = trim($this->input($campo));
            }
        }
        foreach (['correo', 'email', 'usuario'] as $campo) {
            if (isset($limpio[$campo])) {
                $limpio[$campo] = mb_strtolower($limpio[$campo]);
            }
        }
        // La cuenta no se elige: es obligatoria para los cargos con rol y no existe para los demás.
        $rol = $this->rolDelCargo();
        $this->merge($limpio + ['crear_cuenta' => $rol !== null, 'rol_id' => $rol]);
    }

    /** Id del rol que corresponde al cargo elegido, o null si ese cargo no tiene cuenta. */
    private function rolDelCargo(): ?int
    {
        $cargo = filter_var($this->input('cargo_id'), FILTER_VALIDATE_INT) ? Cargo::find($this->input('cargo_id'))?->nombre : null;
        $rol = Rol::nombreParaCargo($cargo);

        return $rol === null ? null : Rol::where('nombre', $rol)->value('id');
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

    /** ¿Se validan los datos de cuenta? Sí, si el cargo da acceso al sistema. */
    protected function conCuenta(): bool
    {
        return $this->input('rol_id') !== null;
    }

    /** ¿Se confirmó usar la persona ya registrada con este DNI? Entonces sus datos no se piden. */
    protected function usaPersonaRegistrada(): bool
    {
        return $this->filled('dni') && $this->input('confirmar_dni') === $this->input('dni') && $this->personaId() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reglas = [
            // La persona puede existir (p. ej. un cliente): el servicio decide si se reutiliza.
            'dni' => ['required', 'regex:/^\d{13}$/'],
            'confirmar_dni' => ['nullable', 'string'],
            ...$this->reglasNombre(),
            'sexo' => ['nullable', 'in:M,F'],
            'correo' => ['nullable', 'email', 'max:150', new CorreoDisponible(personaId: $this->personaId(), usuarioId: $this->usuarioId())],
            'cargo_id' => ['required', 'integer', Rule::exists('cargos', 'id')->whereNull('deleted_at')],
            'fecha_contratacion' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'crear_cuenta' => ['boolean'],
        ];

        if ($this->usaPersonaRegistrada()) {
            $reglas = array_merge($reglas, array_fill_keys(['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'fecha_nacimiento', 'sexo', 'correo'], ['exclude']));
        }

        if ($this->conCuenta()) {
            $reglas += [
                'usuario' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/',
                    Rule::unique(User::class, 'name')->ignore($this->usuarioId())],
                'email' => ['required', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($this->usuarioId()),
                    new CorreoDisponible(personaId: $this->personaId(), usuarioId: $this->usuarioId())],
                'rol_id' => ['nullable', 'integer'], // lo pone prepareForValidation según el cargo
                'password' => $this->reglasPassword(),
            ];
        }

        return $reglas;
    }

    /**
     * Solo los cargos con rol (config/permisos.php, rol_por_cargo) pueden tener
     * cuenta: Vendedor y Ayudante no entran al sistema.
     *
     * @return list<\Closure>
     */
    public function after(): array
    {
        return [function ($validator) {
            if (! $this->conCuenta() || $validator->errors()->has('cargo_id')) {
                return;
            }
            if ($this->input('rol_id') === null) {
                $cargo = Cargo::find($this->input('cargo_id'))?->nombre;
                $validator->errors()->add('cargo_id', $this->usuarioId() !== null
                    ? "Un empleado con cargo {$cargo} no tiene acceso al sistema: dé de baja su cuenta antes de cambiarle el cargo."
                    : "Un empleado con cargo {$cargo} no tiene acceso al sistema.");
            }
        }];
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
        ] + $this->atributosNombre();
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
        ] + $this->mensajesNombre();
    }
}
