<?php

namespace App\Queries;

use App\Models\Cliente;
use App\Models\Venta;
use App\Services\VentaService;
use App\Support\MontoEnLetras;

/**
 * Datos de la factura de una venta, listos para imprimir (SSR y API). Solo lectura.
 */
class FacturaQuery
{
    /** @return array<string, mixed> */
    public function deVenta(int $ventaId): array
    {
        $venta = Venta::with(VentaService::RELACIONES)->findOrFail($ventaId);
        $factura = $venta->factura;
        abort_unless($factura !== null, 404, 'Esta venta no tiene factura.');

        $cai = $factura->cai;
        $cliente = $venta->cliente;
        $subtotal = (float) $venta->subtotal;

        return [
            'venta_id' => $venta->id,
            'numero' => $factura->numero(),
            'anulada' => ! $venta->estaPagada(),
            'fecha_emision' => $factura->fecha_emision,
            'emisor' => ['nombre' => config('ferreteria.nombre'), ...config('ferreteria.emisor')],
            'cai' => [
                'codigo' => $cai->codigo,
                'rango_desde' => $cai->numero($cai->rango_inicial),
                'rango_hasta' => $cai->numero($cai->rango_final),
                'fecha_limite_emision' => $cai->fecha_limite_emision,
            ],
            'cliente' => [
                'nombre' => $venta->nombreCliente(),
                'tipo_documento' => $cliente ? ($cliente->tipo() === Cliente::NATURAL ? 'DNI' : 'RTN') : null,
                'documento' => $cliente?->documento(),
            ],
            'vendedor' => trim($venta->empleado?->persona?->nombre.' '.$venta->empleado?->persona?->apellido) ?: null,
            'metodo_pago' => $venta->metodoPago?->nombre,
            'cobro' => $venta->descripcionCobro(),
            'lineas' => $venta->detalles->map(fn ($linea) => [
                'codigo' => $linea->producto?->codigo,
                'producto' => $linea->producto?->nombre,
                'unidad' => $linea->producto?->unidadMedida?->abreviatura,
                'cantidad' => $linea->cantidad,
                'precio_unitario' => $linea->precio_unitario,
                'subtotal' => number_format($linea->subtotal(), 2, '.', ''),
            ])->all(),
            // Todos los productos pagan ISV: no hay ventas exentas ni exoneradas.
            'tasa_isv' => $subtotal > 0 ? (int) round((float) $venta->impuesto / $subtotal * 100) : 0,
            'subtotal' => $venta->subtotal,
            'impuesto' => $venta->impuesto,
            'total' => $venta->total,
            'total_en_letras' => MontoEnLetras::lempiras($venta->total),
        ];
    }
}
