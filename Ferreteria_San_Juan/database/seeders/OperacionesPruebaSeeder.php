<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Operaciones de prueba: cotizaciones, ventas, rutas y pedidos. DatabaseSeeder
 * NO lo llama (la base se entrega con catálogo, inventario y compras, sin
 * movimientos comerciales). Se usa a mano o en las pruebas:
 *   php artisan db:seed --class=OperacionesPruebaSeeder
 * Requiere DatabaseSeeder.
 */
class OperacionesPruebaSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CotizacionesSeeder::class,
            VentasSeeder::class,
            RutasSeeder::class,
            PedidosSeeder::class,
        ]);
    }
}
