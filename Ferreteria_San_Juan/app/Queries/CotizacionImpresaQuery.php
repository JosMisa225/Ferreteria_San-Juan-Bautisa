<?php

namespace App\Queries;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Support\MontoEnLetras;

/**
 * Datos de una cotización lista para imprimir o enviar al cliente (SSR y API).
 * Solo lectura. Los precios cotizados no incluyen ISV: se muestra el ISV que
 * se sumará si se convierte en venta, para que el cliente vea el total real.
 */
class CotizacionImpresaQuery
{
    /** @return array<string, mixed> */
    public function deCotizacion(int $id): array
    {
        $cotizacion = Cotizacion::with(['cliente.persona', 'cliente.empresa', 'empleado.persona', 'estado', 'detalles.producto.unidadMedida'])
            ->findOrFail($id);
        $cliente = $cotizacion->cliente;
        $tasa = (float) config('ferreteria.isv');
        $subtotal = $cotizacion->calcularTotal();
        $impuesto = round($subtotal * $tasa, 2);
        $total = round($subtotal + $impuesto, 2);

        return [
            'cotizacion_id' => $cotizacion->id,
            'codigo' => $cotizacion->codigo,
            'estado' => $cotizacion->estado?->nombre,
            'fecha' => $cotizacion->fecha,
            'fecha_vencimiento' => $cotizacion->fecha_vencimiento,
            'vencida' => $cotizacion->fecha_vencimiento?->lt(today()) ?? false,
            'emisor' => ['nombre' => config('ferreteria.nombre'), ...config('ferreteria.emisor')],
            'cliente' => [
                'nombre' => $cliente?->nombreMostrar(),
                'tipo_documento' => $cliente ? ($cliente->tipo() === Cliente::NATURAL ? 'DNI' : 'RTN') : null,
                'documento' => $cliente?->documento(),
            ],
            'vendedor' => trim($cotizacion->empleado?->persona?->nombre.' '.$cotizacion->empleado?->persona?->apellido) ?: null,
            'observacion' => $cotizacion->observacion,
            'lineas' => $cotizacion->detalles->map(fn ($linea) => [
                'codigo' => $linea->producto?->codigo,
                'producto' => $linea->producto?->nombre,
                'unidad' => $linea->producto?->unidadMedida?->abreviatura,
                'cantidad' => $linea->cantidad,
                'precio_unitario' => $linea->precio_unitario,
                'subtotal' => number_format($linea->subtotal(), 2, '.', ''),
            ])->all(),
            'tasa_isv' => (int) round($tasa * 100),
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'impuesto' => number_format($impuesto, 2, '.', ''),
            'total' => number_format($total, 2, '.', ''),
            'total_en_letras' => MontoEnLetras::lempiras($total),
        ];
    }
}
