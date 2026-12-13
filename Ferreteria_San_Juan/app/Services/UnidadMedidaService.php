<?php

namespace App\Services;

use App\Models\UnidadMedida;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de unidades de medida (SSR y API). ModelBase completa la auditoría.
 *
 * Reglas:
 * - No se elimina mientras algún producto activo se venda en esa unidad.
 * - Al restaurarla, su nombre y su abreviatura no deben repetirse.
 */
class UnidadMedidaService
{
    /** @param  array{nombre:string, abreviatura:string}  $datos */
    public function crear(array $datos): UnidadMedida
    {
        return DB::transaction(fn () => UnidadMedida::create($datos)->loadCount('productos'));
    }

    /** @param  array{nombre:string, abreviatura:string}  $datos */
    public function actualizar(int $id, array $datos): UnidadMedida
    {
        return DB::transaction(function () use ($id, $datos) {
            $unidad = UnidadMedida::lockForUpdate()->findOrFail($id);
            $unidad->update($datos);

            return $unidad->loadCount('productos');
        });
    }

    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $unidad = UnidadMedida::lockForUpdate()->findOrFail($id);
            $productos = $unidad->productos()->count();
            if ($productos > 0) {
                throw ValidationException::withMessages([
                    'unidad' => "No se puede eliminar «{$unidad->nombre}»: {$productos} ".($productos === 1 ? 'producto se vende' : 'productos se venden').' en esta unidad. Cámbielos de unidad primero.',
                ]);
            }
            $unidad->delete();
        });
    }

    public function restaurar(int $id): UnidadMedida
    {
        return DB::transaction(function () use ($id) {
            $unidad = UnidadMedida::onlyTrashed()->lockForUpdate()->findOrFail($id);
            $repetida = UnidadMedida::where(fn ($q) => $q
                ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($unidad->nombre)])
                ->orWhereRaw('LOWER(abreviatura) = ?', [mb_strtolower($unidad->abreviatura)]))->first();
            if ($repetida) {
                throw ValidationException::withMessages(['unidad' => "Ya existe la unidad «{$repetida->nombre}» ({$repetida->abreviatura}) con ese nombre o abreviatura."]);
            }
            $unidad->restore();

            return $unidad->loadCount('productos');
        });
    }
}
