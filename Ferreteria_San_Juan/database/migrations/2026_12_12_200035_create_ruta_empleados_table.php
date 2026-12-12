<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ruta_empleados', function (Blueprint $table) {
            $table->id();
            // Entidad de asociación auditada (no pivote simple)
            $table->foreignId('ruta_id')
                ->constrained('rutas')->restrictOnDelete();
            $table->foreignId('empleado_id')
                ->constrained('empleados')->restrictOnDelete();
            $table->foreignId('rol_ruta_id')
                ->constrained('roles_ruta')->restrictOnDelete();
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['ruta_id', 'empleado_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ruta_empleados');
    }
};
