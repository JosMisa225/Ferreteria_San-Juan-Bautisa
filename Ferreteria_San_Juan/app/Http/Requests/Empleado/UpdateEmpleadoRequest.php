<?php

namespace App\Http\Requests\Empleado;

use App\Models\Empleado;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Editar un empleado. El DNI no puede ser el de otra persona. Si ya tiene
 * cuenta, se editan sus datos (la contraseña vacía se conserva); si no la
 * tiene y su cargo da acceso, se le pide crearla. La fecha de contratación no cambia.
 */
class UpdateEmpleadoRequest extends StoreEmpleadoRequest
{
    private ?Empleado $empleado = null;

    protected function empleado(): Empleado
    {
        return $this->empleado ??= Empleado::with('usuario')->findOrFail($this->route('empleado'));
    }

    protected function personaId(): ?int
    {
        return $this->empleado()->persona_id;
    }

    protected function usaPersonaRegistrada(): bool
    {
        return false;
    }

    protected function usuarioId(): ?int
    {
        return $this->empleado()->usuario?->id;
    }

    /** Una cuenta antigua cuyo rol ya no entra (Repartidor) cuenta como si no tuviera. */
    protected function conCuenta(): bool
    {
        return ($this->empleado()->usuario?->rolVigente() ?? false) || parent::conCuenta();
    }

    /** @return list<mixed> */
    protected function reglasPassword(): array
    {
        // Con cuenta existente, la contraseña es opcional: vacía = no cambia.
        return $this->usuarioId() !== null
            ? ['nullable', 'confirmed', Password::min(8)->letters()->numbers()]
            : parent::reglasPassword();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reglas = parent::rules();
        $reglas['fecha_contratacion'] = ['exclude'];
        $reglas['dni'][] = Rule::unique('personas', 'dni')->ignore($this->personaId());

        return $reglas;
    }
}
