<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de categorías de productos (SSR y API). ModelBase completa la auditoría.
 *
 * Reglas:
 * - Sin prefijo, el modelo lo toma del nombre (Fontanería → FO).
 * - El prefijo ya no cambia cuando hay productos con códigos de la categoría
 *   (también en la papelera): sus códigos dejarían de coincidir.
 * - No se elimina mientras tenga productos activos.
 */
class CategoriaService
{
    public const RELACIONES = ['proveedores.empresa'];

    /** @param  array{nombre:string, prefijo?:?string}  $datos */
    public function crear(array $datos): Categoria
    {
        return DB::transaction(function () use ($datos) {
            $categoria = Categoria::create(['nombre' => $datos['nombre'], 'prefijo' => $datos['prefijo'] ?? null]);
            $this->asignarProveedores($categoria, $datos);

            return $categoria->load(self::RELACIONES)->loadCount('productos');
        });
    }

    /** @param  array{nombre:string, prefijo?:?string}  $datos */
    public function actualizar(int $id, array $datos): Categoria
    {
        return DB::transaction(function () use ($id, $datos) {
            $categoria = Categoria::lockForUpdate()->findOrFail($id);
            $prefijo = $datos['prefijo'] ?? null;
            if ($prefijo !== null && $prefijo !== $categoria->prefijo) {
                if ($this->tieneCodigos($categoria)) {
                    throw ValidationException::withMessages([
                        'prefijo' => "No se puede cambiar el prefijo: ya hay productos con códigos {$categoria->prefijo}-…",
                    ]);
                }
                $categoria->prefijo = $prefijo;
            }
            $categoria->nombre = $datos['nombre'];
            $categoria->save();
            $this->asignarProveedores($categoria, $datos);

            return $categoria->load(self::RELACIONES)->loadCount('productos');
        });
    }

    /** Proveedores que la surten: misma relación que se marca desde cada proveedor. Sin el campo, no cambia. */
    private function asignarProveedores(Categoria $categoria, array $datos): void
    {
        if (array_key_exists('proveedores', $datos)) {
            $categoria->proveedores()->sync($datos['proveedores'] ?? []);
        }
    }

    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $categoria = Categoria::lockForUpdate()->findOrFail($id);
            $productos = $categoria->productos()->count();
            if ($productos > 0) {
                throw ValidationException::withMessages([
                    'categoria' => "No se puede eliminar «{$categoria->nombre}»: tiene {$productos} ".($productos === 1 ? 'producto' : 'productos').'. Cámbielos de categoría primero.',
                ]);
            }
            $categoria->delete();
        });
    }

    public function restaurar(int $id): Categoria
    {
        return DB::transaction(function () use ($id) {
            $categoria = Categoria::onlyTrashed()->lockForUpdate()->findOrFail($id);
            if (Categoria::whereRaw('LOWER(nombre) = ?', [mb_strtolower($categoria->nombre)])->exists()) {
                throw ValidationException::withMessages(['categoria' => "Ya existe otra categoría «{$categoria->nombre}»."]);
            }
            $categoria->restore();

            return $categoria->load(self::RELACIONES)->loadCount('productos');
        });
    }

    /** ¿Algún producto (también en la papelera) es de la categoría o usa su prefijo? */
    public function tieneCodigos(Categoria $categoria): bool
    {
        return Producto::withTrashed()->where(fn ($p) => $p->where('categoria_id', $categoria->id)
            ->orWhere('codigo', 'like', $categoria->prefijo.'-%'))->exists();
    }
}
