<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Proveedor;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de proveedores, sus teléfonos, las categorías que surten y las marcas que distribuyen (SSR y API).
 * Cada operación es una transacción; ModelBase completa la auditoría.
 */
class ProveedorService
{
    public const RELACIONES = ['empresa.telefonos', 'empresa.cliente', 'categorias', 'marcas'];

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
                    // Aviso claro: la misma empresa puede ser cliente y proveedor,
                    // pero se comparte un solo registro (nombre, RTN, teléfonos).
                    $comoCliente = $empresa->cliente()->exists() ? ' y ya está registrada como CLIENTE' : '';
                    throw ValidationException::withMessages([
                        'rtn' => "Este RTN ya es de «{$empresa->razon_social}»{$comoCliente}.",
                        'confirmar_rtn' => 'Si es la misma empresa, confírmelo: quedará como cliente y proveedor a la vez, con los mismos datos (nombre, RTN y teléfonos). Si no lo es, revise el RTN.',
                    ]);
                }
                if (! $this->telefonos->agregar($empresa, $datos['telefonos'] ?? [], $datos['contactos'] ?? [])) {
                    throw ValidationException::withMessages(['telefonos' => 'Escriba al menos un número de teléfono.']);
                }
            } else {
                $empresa = Empresa::create($this->datosEmpresa($datos));
                $this->telefonos->sincronizar($empresa, $datos['telefonos'] ?? [], $datos['contactos'] ?? []);
            }

            $proveedor = Proveedor::create(['empresa_id' => $empresa->id]);
            // Pivote simple: sync() agrega y quita filas de categoria_proveedor.
            $proveedor->categorias()->sync($datos['categorias']);
            $proveedor->marcas()->sync($datos['marcas'] ?? []);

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
            $this->telefonos->sincronizar($empresa, $datos['telefonos'] ?? [], $datos['contactos'] ?? []);

            $proveedor->categorias()->sync($datos['categorias']);
            $proveedor->marcas()->sync($datos['marcas'] ?? []);

            // Los cambios pueden estar solo en la empresa o en las categorías: se marca
            // también el proveedor como editado. (touch() no dispara "updating" si nada
            // cambió en el mismo segundo.)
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
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function datosEmpresa(array $datos): array
    {
        // Los opcionales omitidos quedan vacíos (reemplazo completo).
        return array_merge(array_fill_keys(self::CAMPOS_EMPRESA, null), Arr::only($datos, self::CAMPOS_EMPRESA));
    }
}
