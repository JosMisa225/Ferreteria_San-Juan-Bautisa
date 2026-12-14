<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El estado de cotización «Convertida» pasa a llamarse «Vendida» (la asigna
 * el módulo de Ventas al convertirla). Solo cambia el dato del catálogo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('estados_cotizacion')->where('nombre', 'Vendida')->exists()) {
            DB::table('estados_cotizacion')->where('nombre', 'Convertida')->update(['nombre' => 'Vendida', 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('estados_cotizacion')->where('nombre', 'Vendida')->update(['nombre' => 'Convertida', 'updated_at' => now()]);
    }
};
