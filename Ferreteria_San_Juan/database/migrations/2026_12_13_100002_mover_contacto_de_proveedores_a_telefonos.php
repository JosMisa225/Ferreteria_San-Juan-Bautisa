<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El contacto pasa de ser un nombre suelto del proveedor a ser el dueño de
     * cada número de la empresa («Carlos, ventas»): así se sabe a quién se
     * llama con cada teléfono. El contacto anterior queda en el primer número.
     */
    public function up(): void
    {
        Schema::table('telefonos', function (Blueprint $table) {
            $table->string('contacto', 100)->nullable()->after('numero');
        });

        foreach (DB::table('proveedores')->whereNotNull('contacto')->get(['empresa_id', 'contacto']) as $proveedor) {
            $primero = DB::table('telefonos')->where('empresa_id', $proveedor->empresa_id)
                ->whereNull('deleted_at')->orderBy('id')->value('id');
            if ($primero !== null) {
                DB::table('telefonos')->where('id', $primero)->update(['contacto' => $proveedor->contacto]);
            }
        }

        Schema::table('proveedores', function (Blueprint $table) {
            $table->dropColumn('contacto');
        });
    }

    public function down(): void
    {
        Schema::table('proveedores', function (Blueprint $table) {
            $table->string('contacto', 100)->nullable()->after('empresa_id');
        });
        Schema::table('telefonos', function (Blueprint $table) {
            $table->dropColumn('contacto');
        });
    }
};
