<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de productos, compartidas por SSR y API.
 * La auditoría (created_by, updated_by, deleted_by) la completa ModelBase.
 */
class ProductoService
{
    /**
     * @param  array<string, mixed>  $datos  datos ya validados
     */
    public function crear(array $datos): Producto
    {
        // refresh() trae los valores por defecto de la BD (existencia = 0).
        return DB::transaction(fn () => Producto::create($datos)->refresh());
    }

    /**
     * @param  array<string, mixed>  $datos  datos ya validados
     */
    public function actualizar(int $id, array $datos): Producto
    {
        return DB::transaction(function () use ($id, $datos) {
            $producto = Producto::lockForUpdate()->findOrFail($id);
            $producto->fill($datos)->save();

            return $producto;
        });
    }

    /** Borrado suave: registra deleted_by. */
    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $producto = Producto::lockForUpdate()->findOrFail($id);
            if ($producto->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar el producto.');
            }
        });
    }

    /** Restaura desde la papelera si sus catálogos siguen activos. */
    public function restaurar(int $id): Producto
    {
        return DB::transaction(function () use ($id) {
            $producto = Producto::onlyTrashed()->lockForUpdate()->findOrFail($id);

            $inactivos = collect([
                'categoría' => [$producto->categoria(), true],
                'marca' => [$producto->marca(), $producto->marca_id !== null],
                'unidad de medida' => [$producto->unidadMedida(), true],
                'estado' => [$producto->estadoProducto(), true],
            ])->filter(fn ($par) => $par[1] && ! $par[0]->exists())->keys();

            if ($inactivos->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'producto' => 'No se puede restaurar: su '.$inactivos->join(', ', ' y ').' está eliminada o no existe.',
                ]);
            }

            if ($producto->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar el producto.');
            }

            return $producto;
        });
    }
}
