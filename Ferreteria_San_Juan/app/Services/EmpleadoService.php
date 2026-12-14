<?php

namespace App\Services;

use App\Models\Empleado;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de empleados y sus cuentas de acceso (SSR y API). Cada
 * operación es una sola transacción.
 *
 * Reglas:
 *  - el DNI de una persona ya registrada (p. ej. un cliente) se reutiliza solo
 *    si se confirma, y sin cambiar sus datos;
 *  - la fecha de contratación no se edita;
 *  - la cuenta (users) es opcional y no se borra nunca: el acceso sigue al
 *    empleado; enviarlo a la papelera cierra sus sesiones y revoca sus tokens;
 *  - nadie puede darse de baja ni quitarse el rol de administrador a sí mismo,
 *    así siempre queda al menos un administrador;
 *  - al cambiar la contraseña de otra persona se revocan sus tokens.
 */
class EmpleadoService
{
    public const RELACIONES = ['persona', 'cargo', 'usuario.rol'];

    /**
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function crear(array $datos): Empleado
    {
        return DB::transaction(function () use ($datos) {
            $persona = Persona::withTrashed()->where('dni', $datos['dni'])->lockForUpdate()->first();

            if ($persona) {
                if ($persona->trashed()) {
                    throw ValidationException::withMessages(['dni' => 'El DNI está en la papelera.']);
                }
                if (Empleado::withTrashed()->where('persona_id', $persona->id)->exists()) {
                    throw ValidationException::withMessages(['dni' => 'El DNI ya está registrado.']);
                }
                if (($datos['confirmar_dni'] ?? null) !== $datos['dni']) {
                    throw ValidationException::withMessages([
                        'dni' => "Este DNI ya es de {$persona->nombreCompleto()}.",
                        'confirmar_dni' => "Confirme si {$persona->nombreCompleto()} es la persona que está contratando. Se usarán sus datos registrados, sin cambiarlos.",
                    ]);
                }
            } else {
                $persona = Persona::create(['dni' => $datos['dni']] + $this->datosPersona($datos));
            }

            $empleado = Empleado::create([
                'persona_id' => $persona->id,
                'cargo_id' => $datos['cargo_id'],
                'fecha_contratacion' => $datos['fecha_contratacion'],
            ]);

            if ($datos['crear_cuenta'] ?? false) {
                $this->crearCuenta($empleado, $datos);
            }

            return $empleado->load(self::RELACIONES);
        });
    }

    /**
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function actualizar(int $id, array $datos): Empleado
    {
        return DB::transaction(function () use ($id, $datos) {
            $empleado = Empleado::with(['persona', 'usuario.rol'])->lockForUpdate()->findOrFail($id);

            $empleado->persona->update(['dni' => $datos['dni']] + $this->datosPersona($datos));
            $empleado->fill(['cargo_id' => $datos['cargo_id']]);

            if (($usuario = $empleado->usuario) && $datos['rol_id'] === null) {
                $this->cerrarAccesos($usuario); // su cargo ya no entra al sistema: la cuenta se conserva sin acceso
            } elseif ($usuario) {
                $this->actualizarCuenta($usuario, $datos);
            } elseif ($datos['crear_cuenta'] ?? false) {
                $this->crearCuenta($empleado, $datos);
            }

            // users no tiene auditoría: el cambio de cuenta queda como edición del empleado.
            $empleado->updated_by = Auth::id();
            $empleado->updated_at = $empleado->freshTimestamp();
            $empleado->save();

            return $empleado->load(self::RELACIONES);
        });
    }

    /** Papelera: el empleado pierde el acceso (sesiones y tokens), la cuenta se conserva. */
    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $empleado = Empleado::with('usuario')->lockForUpdate()->findOrFail($id);

            if ($empleado->usuario?->id === Auth::id()) {
                throw ValidationException::withMessages(['empleado' => 'No puede darse de baja a sí mismo.']);
            }
            if ($empleado->participacionesRuta()->whereHas('ruta', fn ($r) => $r->abiertas())->exists()) {
                throw ValidationException::withMessages(['empleado' => 'No se puede dar de baja: está asignado a una ruta programada o en curso.']);
            }
            if ($empleado->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar el empleado.');
            }

            if ($usuario = $empleado->usuario) {
                $this->cerrarAccesos($usuario);
            }
        });
    }

    /** Devuelve el acceso: la cuenta vuelve a poder iniciar sesión. */
    public function restaurar(int $id): Empleado
    {
        return DB::transaction(function () use ($id) {
            $empleado = Empleado::onlyTrashed()->with('persona')->lockForUpdate()->findOrFail($id);
            if ($empleado->persona->trashed()) {
                throw ValidationException::withMessages(['empleado' => 'La persona de este empleado está en la papelera.']);
            }
            if ($empleado->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar el empleado.');
            }

            return $empleado->load(self::RELACIONES);
        });
    }

    /** @return array<string, mixed> */
    private function datosPersona(array $datos): array
    {
        return [
            'primer_nombre' => $datos['primer_nombre'],
            'segundo_nombre' => $datos['segundo_nombre'] ?? null,
            'primer_apellido' => $datos['primer_apellido'],
            'segundo_apellido' => $datos['segundo_apellido'] ?? null,
            'fecha_nacimiento' => $datos['fecha_nacimiento'],
            'sexo' => $datos['sexo'] ?? null,
            'correo' => $datos['correo'] ?? null,
        ];
    }

    private function crearCuenta(Empleado $empleado, array $datos): User
    {
        return User::create([
            'name' => $datos['usuario'],
            'email' => $datos['email'],
            'password' => $datos['password'], // el cast "hashed" la guarda con bcrypt
            'empleado_id' => $empleado->id,
            'rol_id' => $datos['rol_id'],
        ]);
    }

    private function actualizarCuenta(User $usuario, array $datos): void
    {
        $esUnoMismo = $usuario->id === Auth::id();
        $nuevoRol = Rol::findOrFail($datos['rol_id']);

        if ($esUnoMismo && $usuario->esAdministrador() && $nuevoRol->nombre !== Rol::ADMINISTRADOR) {
            throw ValidationException::withMessages(['cargo_id' => 'No puede quitarse a sí mismo el cargo de administrador.']);
        }

        $usuario->fill(['name' => $datos['usuario'], 'email' => $datos['email'], 'rol_id' => $nuevoRol->id]);
        $cambioClave = filled($datos['password'] ?? null);
        if ($cambioClave) {
            $usuario->password = $datos['password'];
        }
        $usuario->save();

        // Otra persona con contraseña nueva debe volver a iniciar sesión.
        if ($cambioClave && ! $esUnoMismo) {
            $this->cerrarAccesos($usuario);
        }
    }

    /** Revoca tokens de la API y cierra sesiones web guardadas en la base. */
    private function cerrarAccesos(User $usuario): void
    {
        $usuario->tokens()->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $usuario->id)->delete();
        }
    }
}
