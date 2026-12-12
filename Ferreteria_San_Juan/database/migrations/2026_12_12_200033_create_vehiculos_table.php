<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehiculos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_vehiculo_id')
                ->constrained('tipos_vehiculo')->restrictOnDelete();
            // la marca se obtiene del modelo
            $table->foreignId('modelo_vehiculo_id')
                ->constrained('modelos_vehiculo')->restrictOnDelete();
            $table->string('placa', 15)->unique();
            $table->smallInteger('anio')->nullable();
            $table->string('color', 30)->nullable();
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehiculos');
    }
};
