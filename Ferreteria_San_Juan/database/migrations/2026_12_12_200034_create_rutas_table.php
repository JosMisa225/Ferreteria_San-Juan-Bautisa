<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rutas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->foreignId('vehiculo_id')
                ->constrained('vehiculos')->restrictOnDelete();
            $table->foreignId('estado_ruta_id')
                ->constrained('estados_ruta')->restrictOnDelete();
            $table->date('fecha');
            $table->dateTime('hora_salida')->nullable();
            $table->dateTime('hora_regreso')->nullable();
            $table->text('observacion')->nullable();
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rutas');
    }
};
