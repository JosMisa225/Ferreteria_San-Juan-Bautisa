<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personas', function (Blueprint $table) {
            $table->id();
            // DNI obligatorio para clientes y empleados (se valida en la aplicación).
            $table->string('dni', 15)->nullable()->unique();
            $table->string('rtn', 20)->nullable()->unique();
            // Primer nombre y primer apellido obligatorios; los segundos, opcionales.
            $table->string('primer_nombre', 50);
            $table->string('segundo_nombre', 50)->nullable();
            $table->string('primer_apellido', 50);
            $table->string('segundo_apellido', 50)->nullable();
            // Obligatoria para clientes y empleados (se valida en la aplicación: mayores de 18).
            $table->date('fecha_nacimiento')->nullable();
            $table->char('sexo', 1)->nullable(); // M / F
            $table->string('correo', 150)->nullable()->unique();
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personas');
    }
};
