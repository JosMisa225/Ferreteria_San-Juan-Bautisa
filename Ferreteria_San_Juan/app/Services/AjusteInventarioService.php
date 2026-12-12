<?php

namespace App\Services;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\TipoMovimiento;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ajustes manuales del kardex (SSR y API). Los movimientos de compras y
 * ventas no se tocan aquí: solo cambian desde su módulo.
 *
 * Reglas:
 *  - registrar suma (Ajuste positivo) o resta (Ajuste negativo) existencia,
 *    nunca por debajo de cero, con un motivo obligatorio;
 *  - editar solo cambia el motivo;
 *  - eliminar deshace su efecto (falla si dejaría existencia negativa) y
 *    restaurar lo vuelve a aplicar.
 */
class AjusteInventarioService
{
    public const RELACIONES = ['producto.unidadMedida', 'tipo', 'empleado.persona'];

    public function __construct(private InventarioService $inventario) {}

    /**
     * @param  array{producto_id:int,sentido:string,cantidad:numeric-string|float,observacion:string}  $datos
     */
    public function crear(array $datos): MovimientoInventario
    {
        return DB::transaction(function () use ($datos) {
            $producto = Producto::whereKey($datos['producto_id'])->lockForUpdate()->firstOrFail();

            $movimiento = $this->inventario->registrar(
                $producto,
                $datos['sentido'] === 'entrada' ? TipoMovimiento::AJUSTE_POSITIVO : TipoMovimiento::AJUSTE_NEGATIVO,
                (float) $datos['cantidad'],
                observacion: $datos['observacion'],
            );

            return $movimiento->load(self::RELACIONES);
        });
    }

    /**
     * @param  array{observacion:string}  $datos
     */
    public function actualizar(int $id, array $datos): MovimientoInventario
    {
        return DB::transaction(function () use ($id, $datos) {
            $movimiento = $this->ajuste(MovimientoInventario::query(), $id);
            $movimiento->update(['observacion' => $datos['observacion']]);

            return $movimiento->load(self::RELACIONES);
        });
    }

    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $movimiento = $this->ajuste(MovimientoInventario::query(), $id);
            $this->inventario->eliminarMovimiento($movimiento, $this->producto($movimiento));
        });
    }

    public function restaurar(int $id): MovimientoInventario
    {
        return DB::transaction(function () use ($id) {
            $movimiento = $this->ajuste(MovimientoInventario::onlyTrashed(), $id);
            $this->inventario->restaurarMovimiento($movimiento, $this->producto($movimiento));

            return $movimiento->load(self::RELACIONES);
        });
    }

    /** Busca y bloquea el movimiento; rechaza los que no son ajustes manuales. */
    private function ajuste($consulta, int $id): MovimientoInventario
    {
        $movimiento = $consulta->with('tipo')->lockForUpdate()->findOrFail($id);
        if (! $movimiento->esAjusteManual()) {
            throw ValidationException::withMessages([
                'movimiento' => "Este movimiento pertenece a {$movimiento->origen()}: solo cambia desde ese módulo.",
            ]);
        }

        return $movimiento;
    }

    /** El producto puede estar en la papelera: su existencia también cuenta. */
    private function producto(MovimientoInventario $movimiento): Producto
    {
        return Producto::withTrashed()->whereKey($movimiento->producto_id)->lockForUpdate()->firstOrFail();
    }
}
