<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cotizaciones', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->foreignId('cliente_id')
                ->constrained('clientes')->restrictOnDelete();
            $table->foreignId('empleado_id')
                ->constrained('empleados')->restrictOnDelete();
            $table->foreignId('estado_cotizacion_id')
                ->constrained('estados_cotizacion')->restrictOnDelete();
            $table->date('fecha');
            $table->date('fecha_vencimiento');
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
        Schema::dropIfExists('cotizaciones');
    }
};
