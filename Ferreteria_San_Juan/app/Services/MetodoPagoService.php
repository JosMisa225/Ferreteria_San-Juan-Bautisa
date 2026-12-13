<?php

namespace App\Services;

use App\Models\MetodoPago;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de métodos de pago (SSR y API). ModelBase completa la auditoría.
 *
 * Reglas:
 * - «Efectivo» no se renombra ni se elimina: el cobro lo reconoce por su
 *   nombre para pedir con cuánto paga el cliente y calcular el cambio.
 * - Eliminar un método solo lo saca del cobro: las ventas y pedidos que ya
 *   lo usaron lo siguen mostrando (la relación incluye la papelera).
 */
class MetodoPagoService
{
    public const CONTEOS = ['ventas', 'pedidos'];

    /** @param  array{nombre:string}  $datos */
    public function crear(array $datos): MetodoPago
    {
        return DB::transaction(fn () => MetodoPago::create($datos)->loadCount(self::CONTEOS));
    }

    /** @param  array{nombre:string}  $datos */
    public function actualizar(int $id, array $datos): MetodoPago
    {
        return DB::transaction(function () use ($id, $datos) {
            $metodo = MetodoPago::lockForUpdate()->findOrFail($id);
            if ($metodo->esEfectivo() && $datos['nombre'] !== MetodoPago::EFECTIVO) {
                throw ValidationException::withMessages([
                    'nombre' => '«Efectivo» no se puede renombrar: el cobro lo usa para calcular el cambio.',
                ]);
            }
            $metodo->update($datos);

            return $metodo->loadCount(self::CONTEOS);
        });
    }

    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $metodo = MetodoPago::lockForUpdate()->findOrFail($id);
            if ($metodo->esEfectivo()) {
                throw ValidationException::withMessages([
                    'metodo' => '«Efectivo» no se puede eliminar: siempre se acepta en la tienda.',
                ]);
            }
            $metodo->delete();
        });
    }

    public function restaurar(int $id): MetodoPago
    {
        return DB::transaction(function () use ($id) {
            $metodo = MetodoPago::onlyTrashed()->lockForUpdate()->findOrFail($id);
            if (MetodoPago::whereRaw('LOWER(nombre) = ?', [mb_strtolower($metodo->nombre)])->exists()) {
                throw ValidationException::withMessages(['metodo' => "Ya existe otro método «{$metodo->nombre}»."]);
            }
            $metodo->restore();

            return $metodo->loadCount(self::CONTEOS);
        });
    }
}
