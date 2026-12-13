<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Catálogos de acceso: el rol «Cajero/Vendedor» pasa a ser solo «Cajero»
 * (el vendedor ya no tiene cuenta) y se agrega el cargo «Ayudante», que
 * puede ir en una ruta de reparto pero nunca tiene cuenta.
 * En una base nueva no hace nada: los crea CatalogosAccesoSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->where('nombre', 'Cajero/Vendedor')->update(['nombre' => 'Cajero', 'updated_at' => now()]);

        $admin = DB::table('users')->orderBy('id')->value('id');
        if ($admin !== null && ! DB::table('cargos')->where('nombre', 'Ayudante')->exists()) {
            DB::table('cargos')->insert(['nombre' => 'Ayudante', 'created_by' => $admin, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('roles')->where('nombre', 'Cajero')->update(['nombre' => 'Cajero/Vendedor']);
        DB::table('cargos')->where('nombre', 'Ayudante')->delete();
    }
};
