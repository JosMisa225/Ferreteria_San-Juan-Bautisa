<?php

namespace App\Services;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\TipoMovimiento;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Único punto que cambia la existencia de un producto: registra el
 * movimiento en el kardex y suma o resta según la naturaleza del tipo.
 *
 * Debe llamarse dentro de una transacción y con el producto bloqueado
 * (lockForUpdate) para que dos ventas simultáneas no vendan lo mismo.
 */
class InventarioService
{
    /**
     * @param  array{compra_id?:int,venta_id?:int,pedido_id?:int}  $origen  como máximo uno
     * @param  string  $campoError  campo donde se informa la falta de existencia
     * @param  \DateTimeInterface|null  $fecha  fecha del movimiento (por defecto, ahora)
     */
    public function registrar(
        Producto $producto,
        string $tipo,
        float $cantidad,
        array $origen = [],
        ?string $observacion = null,
        string $campoError = 'cantidad',
        ?\DateTimeInterface $fecha = null,
    ): MovimientoInventario {
        $tipoMovimiento = TipoMovimiento::where('nombre', $tipo)->firstOrFail();
        $this->cambiarExistencia($producto, $tipoMovimiento->esEntrada() ? $cantidad : -$cantidad, $campoError);

        return MovimientoInventario::create($origen + [
            'producto_id' => $producto->id,
            'tipo_movimiento_id' => $tipoMovimiento->id,
            'empleado_id' => Auth::user()->empleado_id,
            'cantidad' => $cantidad,
            'observacion' => $observacion,
            'fecha' => $fecha ?? now(),
        ]);
    }

    /**
     * Envía un movimiento a la papelera y deshace su efecto en la existencia
     * (así la suma del kardex sigue igual a la existencia).
     * $producto debe estar bloqueado (lockForUpdate).
     */
    public function eliminarMovimiento(MovimientoInventario $movimiento, Producto $producto, string $campoError = 'movimiento'): void
    {
        $this->cambiarExistencia($producto, -$movimiento->cantidadConSigno(), $campoError);
        if ($movimiento->delete() === false) {
            throw new \RuntimeException('No se pudo eliminar el movimiento.');
        }
    }

    /** Saca un movimiento de la papelera y vuelve a aplicar su efecto. */
    public function restaurarMovimiento(MovimientoInventario $movimiento, Producto $producto, string $campoError = 'movimiento'): void
    {
        $this->cambiarExistencia($producto, $movimiento->cantidadConSigno(), $campoError);
        if ($movimiento->restore() === false) {
            throw new \RuntimeException('No se pudo restaurar el movimiento.');
        }
    }

    /** Suma (o resta, si $delta es negativo) a la existencia; nunca la deja negativa. */
    private function cambiarExistencia(Producto $producto, float $delta, string $campoError): void
    {
        $existencia = (float) $producto->existencia;

        if ($delta < 0 && -$delta > $existencia) {
            throw ValidationException::withMessages([
                $campoError => "Existencia insuficiente de {$producto->nombre}: hay "
                    .rtrim(rtrim(number_format($existencia, 2, '.', ''), '0'), '.').'.',
            ]);
        }

        // existencia no es fillable: solo cambia aquí, junto con su movimiento.
        $producto->existencia = round($existencia + $delta, 2);
        $producto->save();
    }
}
