<?php

namespace App\Services;

use App\Models\ContactoEmpresa;
use App\Models\Empresa;
use App\Models\Persona;
use App\Models\Proveedor;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de proveedores, sus teléfonos y contactos (SSR y API).
 * Cada operación es una transacción; ModelBase completa la auditoría.
 */
class ProveedorService
{
    public const RELACIONES = ['empresa.telefonos', 'empresa.cliente', 'contactos.persona.telefonos', 'contactos.cargo'];

    public function __construct(private TelefonoService $telefonos) {}

    private const CAMPOS_EMPRESA = ['razon_social', 'rtn', 'correo', 'direccion'];

    /**
     * Crea el proveedor. Si el RTN ya es de una empresa (p. ej. un cliente
     * jurídico), la reutiliza solo con confirmación (confirmar_rtn) y sin
     * cambiar sus datos; solo se le agregan los teléfonos nuevos.
     *
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function crear(array $datos): Proveedor
    {
        return DB::transaction(function () use ($datos) {
            $empresa = Empresa::withTrashed()->where('rtn', $datos['rtn'])->lockForUpdate()->first();

            if ($empresa) {
                if ($empresa->trashed()) {
                    throw ValidationException::withMessages(['rtn' => 'La empresa con este RTN está eliminada.']);
                }
                if (Proveedor::withTrashed()->where('empresa_id', $empresa->id)->exists()) {
                    throw ValidationException::withMessages([
                        'rtn' => 'Esta empresa ya es proveedor (revise también la papelera).',
                    ]);
                }
                if (($datos['confirmar_rtn'] ?? null) !== $datos['rtn']) {
                    throw ValidationException::withMessages([
                        'rtn' => "Este RTN ya es de «{$empresa->razon_social}».",
                        'confirmar_rtn' => 'Confirme si es la misma empresa. Se usarán sus datos registrados, sin cambiarlos.',
                    ]);
                }
                if (! $this->telefonos->agregar($empresa, $datos['telefonos'] ?? [])) {
                    throw ValidationException::withMessages(['telefonos' => 'Escriba al menos un número de teléfono.']);
                }
            } else {
                $empresa = Empresa::create($this->datosEmpresa($datos));
                $this->telefonos->sincronizar($empresa, $datos['telefonos'] ?? []);
            }

            $proveedor = Proveedor::create(['empresa_id' => $empresa->id]);

            return $proveedor->load(self::RELACIONES);
        });
    }

    /**
     * PUT = reemplazo completo de los datos de la empresa y sus teléfonos.
     *
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function actualizar(int $id, array $datos): Proveedor
    {
        return DB::transaction(function () use ($id, $datos) {
            $proveedor = Proveedor::lockForUpdate()->findOrFail($id);
            $empresa = Empresa::lockForUpdate()->findOrFail($proveedor->empresa_id);

            $empresa->update($this->datosEmpresa($datos));
            $this->telefonos->sincronizar($empresa, $datos['telefonos'] ?? []);

            // Los cambios están en la empresa: se marca también el proveedor como editado.
            // (touch() no dispara "updating" si nada cambió en el mismo segundo.)
            $proveedor->updated_by = Auth::id();
            $proveedor->updated_at = $proveedor->freshTimestamp();
            $proveedor->save();

            return $proveedor->load(self::RELACIONES);
        });
    }

    /** Borrado suave del proveedor; su empresa (que puede ser cliente) se conserva. */
    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $proveedor = Proveedor::lockForUpdate()->findOrFail($id);
            if ($proveedor->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar el proveedor.');
            }
        });
    }

    public function restaurar(int $id): Proveedor
    {
        return DB::transaction(function () use ($id) {
            $proveedor = Proveedor::onlyTrashed()->lockForUpdate()->findOrFail($id);
            if (! Empresa::whereKey($proveedor->empresa_id)->exists()) {
                throw ValidationException::withMessages(['proveedor' => 'No se puede restaurar: su empresa está eliminada.']);
            }
            if ($proveedor->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar el proveedor.');
            }

            return $proveedor->load(self::RELACIONES);
        });
    }

    /**
     * Agrega una persona como contacto. Con DNI de una persona ya registrada
     * la reutiliza; si ya fue contacto y se quitó, lo vuelve a activar.
     *
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function agregarContacto(int $proveedorId, array $datos): ContactoEmpresa
    {
        return DB::transaction(function () use ($proveedorId, $datos) {
            $proveedor = Proveedor::lockForUpdate()->findOrFail($proveedorId);
            $persona = $this->personaDelContacto($datos);

            $contacto = ContactoEmpresa::withTrashed()
                ->where('empresa_id', $proveedor->empresa_id)
                ->where('persona_id', $persona->id)
                ->lockForUpdate()
                ->first();

            if ($contacto && ! $contacto->trashed()) {
                throw ValidationException::withMessages(['dni' => 'Esta persona ya es contacto de la empresa.']);
            }
            if ($contacto) {
                $contacto->restore();
                $contacto->update(['cargo_contacto_id' => $datos['cargo_contacto_id']]);
            } else {
                $contacto = ContactoEmpresa::create([
                    'empresa_id' => $proveedor->empresa_id,
                    'persona_id' => $persona->id,
                    'cargo_contacto_id' => $datos['cargo_contacto_id'],
                ]);
            }

            if (! empty($datos['telefono']) && ! $persona->telefonos()->where('numero', $datos['telefono'])->exists()) {
                $persona->telefonos()->create(['numero' => $datos['telefono']]);
            }

            if (! $persona->correo && ! $persona->telefonos()->exists()) {
                throw ValidationException::withMessages(['telefono' => 'Escriba un teléfono o un correo para poder contactarle.']);
            }

            return $contacto->load(['persona.telefonos', 'cargo']);
        });
    }

    /** Quita el contacto (borrado suave); la persona se conserva. */
    public function quitarContacto(int $proveedorId, int $contactoId): void
    {
        DB::transaction(function () use ($proveedorId, $contactoId) {
            $proveedor = Proveedor::findOrFail($proveedorId);
            $contacto = ContactoEmpresa::where('empresa_id', $proveedor->empresa_id)
                ->lockForUpdate()->findOrFail($contactoId);
            $contacto->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function personaDelContacto(array $datos): Persona
    {
        if (! empty($datos['dni'])) {
            $persona = Persona::withTrashed()->where('dni', $datos['dni'])->lockForUpdate()->first();
            if ($persona?->trashed()) {
                throw ValidationException::withMessages(['dni' => 'La persona con este DNI está eliminada.']);
            }
        }
        $persona ??= null;
        $faltaCorreo = ! empty($datos['correo']) && ! $persona?->correo;
        if ($faltaCorreo && Persona::withTrashed()->where('correo', $datos['correo'])->exists()) {
            throw ValidationException::withMessages(['correo' => 'Ya existe una persona con este correo.']);
        }
        if ($persona) {
            // Se reutiliza tal como está registrada; solo se completa el correo si no tenía.
            if ($faltaCorreo) {
                $persona->update(['correo' => $datos['correo']]);
            }

            return $persona;
        }

        if (empty($datos['nombre']) || empty($datos['apellido'])) {
            throw ValidationException::withMessages(['nombre' => 'No hay una persona con ese DNI: escriba nombre y apellido.']);
        }

        return Persona::create(Arr::only($datos, ['dni', 'nombre', 'apellido', 'correo']));
    }

    /**
     * Deja exactamente los números indicados: conserva los que siguen,
     * envía a la papelera (uno por uno, auditado) los quitados y crea los nuevos.
     *
     * @param  list<string>  $numeros
     */
    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function datosEmpresa(array $datos): array
    {
        // Los opcionales omitidos quedan vacíos (reemplazo completo).
        return array_merge(array_fill_keys(self::CAMPOS_EMPRESA, null), Arr::only($datos, self::CAMPOS_EMPRESA));
    }
}
