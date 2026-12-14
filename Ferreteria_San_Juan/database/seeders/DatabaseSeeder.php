<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * No se usa WithoutModelEvents: los eventos de ModelBase registran la auditoría.
     * Carga catálogo, personal, clientes, proveedores, vehículos, inventario y
     * compras. Sin cotizaciones, ventas, rutas ni pedidos: esos están en
     * OperacionesPruebaSeeder, que se ejecuta aparte si hacen falta.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Estos seeders son solo para el entorno local.');
        }

        $this->call([
            AdministradorInicialSeeder::class,
            CatalogosAccesoSeeder::class,
            CatalogosSeeder::class,
            EmpleadosSeeder::class, // datos de prueba
            CuentasPruebaSeeder::class, // datos de prueba
            ProductosSeeder::class, // datos de prueba
            ClientesSeeder::class, // datos de prueba
            DireccionesClientesSeeder::class, // datos de prueba
            InventarioInicialSeeder::class, // datos de prueba
            CaiSeeder::class, // CAI ficticio para poder facturar
            ProveedoresSeeder::class, // datos de prueba
            ComprasSeeder::class, // datos de prueba
            AjustesInventarioSeeder::class, // datos de prueba
            VehiculosSeeder::class, // datos de prueba
        ]);
    }
}
