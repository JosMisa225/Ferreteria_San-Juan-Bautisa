<?php

namespace App\Services;

use App\Models\Marca;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de marcas de productos (SSR y API). ModelBase completa la auditoría.
 */
class MarcaService
{
    public const RELACIONES = ['proveedores.empresa'];

    /** @param  array{nombre:string, proveedores?:list<int>|null}  $datos */
    public function crear(array $datos): Marca
    {
        return DB::transaction(function () use ($datos) {
            $marca = Marca::create(['nombre' => $datos['nombre']]);
            $this->asignarProveedores($marca, $datos);

            return $marca->load(self::RELACIONES)->loadCount('productos');
        });
    }

    /** @param  array{nombre:string, proveedores?:list<int>|null}  $datos */
    public function actualizar(int $id, array $datos): Marca
    {
        return DB::transaction(function () use ($id, $datos) {
            $marca = Marca::lockForUpdate()->findOrFail($id);
            $marca->update(['nombre' => $datos['nombre']]);
            $this->asignarProveedores($marca, $datos);

            return $marca->load(self::RELACIONES)->loadCount('productos');
        });
    }

    /** Proveedores que la distribuyen: misma relación que se marca desde cada proveedor. Sin el campo, no cambia. */
    private function asignarProveedores(Marca $marca, array $datos): void
    {
        if (array_key_exists('proveedores', $datos)) {
            $marca->proveedores()->sync($datos['proveedores'] ?? []);
        }
    }

    /** No se elimina una marca que todavía tienen productos activos. */
    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $marca = Marca::lockForUpdate()->findOrFail($id);
            $productos = $marca->productos()->count();
            if ($productos > 0) {
                throw ValidationException::withMessages([
                    'marca' => "No se puede eliminar «{$marca->nombre}»: la usan {$productos} ".($productos === 1 ? 'producto' : 'productos').'. Cámbieles la marca primero.',
                ]);
            }
            $marca->delete();
        });
    }

    public function restaurar(int $id): Marca
    {
        return DB::transaction(function () use ($id) {
            $marca = Marca::onlyTrashed()->lockForUpdate()->findOrFail($id);
            if (Marca::whereRaw('LOWER(nombre) = ?', [mb_strtolower($marca->nombre)])->exists()) {
                throw ValidationException::withMessages(['marca' => "Ya existe otra marca «{$marca->nombre}»."]);
            }
            $marca->restore();

            return $marca->load(self::RELACIONES)->loadCount('productos');
        });
    }
}
