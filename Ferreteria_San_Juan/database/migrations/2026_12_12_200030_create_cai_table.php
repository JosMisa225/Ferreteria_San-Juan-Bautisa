<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cai', function (Blueprint $table) {
            $table->id();
            // Clave de Autorización de Impresión (SAR)
            $table->string('codigo', 40)->unique();
            $table->char('establecimiento', 3);
            $table->char('punto_emision', 3);
            $table->char('tipo_documento', 2);
            $table->integer('rango_inicial');
            $table->integer('rango_final');
            $table->date('fecha_limite_emision');
            // Solo un CAI activo a la vez (regla validada en la aplicación)
            $table->boolean('activo')->default(true);
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Reglas CHECK (MySQL 8 las aplica). SQLite de pruebas no admite añadirlas con ALTER TABLE.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE cai ADD CONSTRAINT chk_cai_rango CHECK (rango_inicial <= rango_final)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cai');
    }
};
