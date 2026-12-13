<?php

namespace Tests\Feature\Ventas;

use App\Models\Cai;
use App\Models\EstadoVenta;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\TipoMovimiento;
use App\Models\User;
use App\Services\InventarioService;
use Tests\Feature\Cotizaciones\ConDatosDeCotizacion;

/**
 * Catálogos de venta, existencias iniciales (ajuste positivo) y CAI de prueba.
 * Martillo: L 185.50, 10 en existencia. Llave: L 240.00, 5 en existencia.
 */
trait ConDatosDeVenta
{
    use ConDatosDeCotizacion;

    protected MetodoPago $efectivo;

    protected MetodoPago $tarjeta;

    protected function prepararVentas(User $actor): void
    {
        $this->prepararDatos($actor);

        $this->comoActor($actor, function () {
            EstadoVenta::create(['nombre' => 'Pagada']);
            EstadoVenta::create(['nombre' => 'Anulada']);
            $this->efectivo = MetodoPago::create(['nombre' => 'Efectivo']);
            $this->tarjeta = MetodoPago::create(['nombre' => 'Tarjeta']);
            foreach ([
                'Salida por venta' => 'salida',
                'Devolución por anulación' => 'entrada',
                'Ajuste positivo' => 'entrada',
            ] as $nombre => $naturaleza) {
                TipoMovimiento::create(['nombre' => $nombre, 'naturaleza' => $naturaleza]);
            }

            $inventario = app(InventarioService::class);
            $inventario->registrar($this->martillo, 'Ajuste positivo', 10, observacion: 'Inventario inicial');
            $inventario->registrar($this->llave, 'Ajuste positivo', 5, observacion: 'Inventario inicial');
        });
    }

    protected function crearCai(User $actor, array $cambios = []): Cai
    {
        return $this->comoActor($actor, fn () => Cai::create(array_merge([
            'codigo' => 'CAI-PRUEBA-0001',
            'establecimiento' => '000',
            'punto_emision' => '001',
            'tipo_documento' => '01',
            'rango_inicial' => 1,
            'rango_final' => 2,
            'fecha_limite_emision' => now()->addYear()->toDateString(),
            'activo' => true,
        ], $cambios)));
    }

    /** @return array<string, mixed> */
    protected function datosVenta(array $cambios = []): array
    {
        return array_merge([
            'metodo_pago_id' => $this->efectivo->id,
            // Cobro: el servidor usa el que corresponde al método (efectivo: monto; otro: referencia).
            'monto_recibido' => '100000',
            'referencia_pago' => 'REF-0001',
            'detalles' => [
                ['producto_id' => $this->martillo->id, 'cantidad' => '2'],
                ['producto_id' => $this->llave->id, 'cantidad' => '1.5'],
            ],
        ], $cambios);
    }

    protected function existencia(Producto $producto): string
    {
        return $producto->fresh()->existencia;
    }
}
