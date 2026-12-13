<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modelos_vehiculo', function (Blueprint $table) {
            $table->id();
            // N:1 — una marca tiene muchos modelos
            $table->foreignId('marca_vehiculo_id')
                ->constrained('marcas_vehiculo')->restrictOnDelete();
            // N:1 — el modelo define el tipo (una Hilux siempre es pickup)
            $table->foreignId('tipo_vehiculo_id')
                ->constrained('tipos_vehiculo')->restrictOnDelete();
            $table->string('nombre', 50);
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['marca_vehiculo_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modelos_vehiculo');
    }
};
