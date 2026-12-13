<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Un correo pertenece a un solo dueño en todo el sistema: no puede estar ya
 * registrado en otra persona (cliente o empleado), en otra empresa (cliente
 * jurídico o proveedor) ni en la cuenta de acceso de otra persona.
 *
 * Se ignora al propio dueño: su persona, su empresa (la misma empresa puede
 * ser cliente y proveedor) y su cuenta (un empleado puede usar el mismo correo
 * personal y de acceso). Sin distinguir mayúsculas.
 */
class CorreoDisponible implements ValidationRule
{
    public function __construct(
        private ?int $personaId = null,
        private ?int $empresaId = null,
        private ?int $usuarioId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }
        $correo = mb_strtolower(trim($value));

        $persona = DB::table('personas')->whereRaw('lower(correo) = ?', [$correo])
            ->when($this->personaId, fn ($q) => $q->where('id', '!=', $this->personaId))
            ->exists();
        if ($persona) {
            $fail('Este correo ya lo tiene otra persona registrada (cliente o empleado).');

            return;
        }

        $empresa = DB::table('empresas')->whereRaw('lower(correo) = ?', [$correo])
            ->when($this->empresaId, fn ($q) => $q->where('id', '!=', $this->empresaId))
            ->value('razon_social');
        if ($empresa) {
            $fail("Este correo ya es de la empresa «{$empresa}».");

            return;
        }

        $cuenta = DB::table('users')
            ->leftJoin('empleados', 'empleados.id', '=', 'users.empleado_id')
            ->whereRaw('lower(users.email) = ?', [$correo])
            ->when($this->usuarioId, fn ($q) => $q->where('users.id', '!=', $this->usuarioId))
            // La cuenta de la misma persona no cuenta como otro dueño.
            ->when($this->personaId, fn ($q) => $q->where(fn ($q) => $q
                ->whereNull('empleados.persona_id')->orWhere('empleados.persona_id', '!=', $this->personaId)))
            ->exists();
        if ($cuenta) {
            $fail('Este correo ya es el de una cuenta de acceso de otra persona.');
        }
    }
}
