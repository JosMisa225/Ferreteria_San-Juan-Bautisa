<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrige la migración 2026_12_13_100004: en su primera versión no renombraba
 * el rol «Cajero/Vendedor» y esas cuentas quedaban sin permisos (config/permisos.php
 * usa «Cajero»). Si ya se renombró, no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('roles')->where('nombre', 'Cajero')->exists()) {
            DB::table('roles')->where('nombre', 'Cajero/Vendedor')->update(['nombre' => 'Cajero', 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Nada: el nombre correcto es «Cajero».
    }
};
