<?php

namespace Tests\Feature\Compras;

use App\Models\Categoria;
use App\Models\Proveedor;
use App\Models\TipoMovimiento;
use App\Models\User;
use App\Services\ProveedorService;
use Tests\Feature\Ventas\ConDatosDeVenta;

/**
 * Datos de venta (martillo con 10 y llave con 5 en existencia), los tipos de
 * movimiento de compra y dos proveedores que surten todas las categorías.
 */
trait ConDatosDeCompra
{
    use ConDatosDeVenta;

    protected Proveedor $provTruper;

    protected Proveedor $provAceros;

    protected function prepararCompras(User $actor): void
    {
        $this->prepararVentas($actor);

        $this->comoActor($actor, function () {
            TipoMovimiento::create(['nombre' => 'Entrada por compra', 'naturaleza' => 'entrada']);
            TipoMovimiento::create(['nombre' => 'Ajuste negativo', 'naturaleza' => 'salida']);
            $servicio = app(ProveedorService::class);
            // Ambos surten todas las categorías de los productos de prueba.
            $todas = Categoria::pluck('id')->all();
            $this->provTruper = $servicio->crear(['razon_social' => 'Distribuidora Truper', 'rtn' => '08019015555501', 'categorias' => $todas]);
            $this->provAceros = $servicio->crear(['razon_social' => 'Aceros del Norte', 'rtn' => '08019015555502', 'categorias' => $todas]);
        });
    }

    /** @return array<string, mixed> */
    protected function datosCompra(array $cambios = []): array
    {
        return array_merge([
            'proveedor_id' => $this->provTruper->id,
            'numero_factura_proveedor' => '0000010100000001',
            'fecha' => now()->subDay()->format('Y-m-d H:i'),
            'observacion' => 'Pedido semanal',
            'detalles' => [
                ['producto_id' => $this->martillo->id, 'cantidad' => '20', 'costo_unitario' => '120.50'],
                ['producto_id' => $this->llave->id, 'cantidad' => '4.5', 'costo_unitario' => '150'],
            ],
        ], $cambios);
    }
}
