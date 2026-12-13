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
 *  - registrar recibe lo que hay realmente (conteo) y guarda la diferencia
 *    con el sistema: si sobra, Ajuste positivo; si falta, Ajuste negativo.
 *    El motivo de la lista y la comparación quedan en la observación;
 *  - editar solo cambia el motivo;
 *  - eliminar deshace su efecto (falla si dejaría existencia negativa) y
 *    restaurar lo vuelve a aplicar.
 */
class AjusteInventarioService
{
    public const RELACIONES = ['producto.unidadMedida', 'tipo', 'empleado.persona'];

    public function __construct(private InventarioService $inventario) {}

    /**
     * @param  array{producto_id:int,existencia_real:numeric-string|float,motivo:string,detalle?:string|null}  $datos
     */
    public function crear(array $datos): MovimientoInventario
    {
        return DB::transaction(function () use ($datos) {
            // Con el producto bloqueado, la existencia no cambia mientras se compara.
            $producto = Producto::whereKey($datos['producto_id'])->lockForUpdate()->firstOrFail();
            $sistema = round((float) $producto->existencia, 2);
            $real = round((float) $datos['existencia_real'], 2);
            $diferencia = round($real - $sistema, 2);

            if ($diferencia == 0) {
                throw ValidationException::withMessages([
                    'existencia_real' => "El sistema ya tiene {$this->numero($sistema)}: no hace falta ajustar.",
                ]);
            }

            $movimiento = $this->inventario->registrar(
                $producto,
                $diferencia > 0 ? TipoMovimiento::AJUSTE_POSITIVO : TipoMovimiento::AJUSTE_NEGATIVO,
                abs($diferencia),
                observacion: $this->observacion($datos, $sistema, $real),
                campoError: 'existencia_real',
            );

            return $movimiento->load(self::RELACIONES);
        });
    }

    /** Ej.: «Producto dañado: bolsas rotas (sistema 50, contado 48)». */
    private function observacion(array $datos, float $sistema, float $real): string
    {
        $texto = $datos['motivo'].(empty($datos['detalle']) ? '' : ': '.$datos['detalle']);

        return mb_substr($texto, 0, 200)." (sistema {$this->numero($sistema)}, contado {$this->numero($real)})";
    }

    private function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 2, '.', ''), '0'), '.');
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
