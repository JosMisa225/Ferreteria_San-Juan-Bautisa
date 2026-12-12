<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleados', function (Blueprint $table) {
            $table->id();
            // 1:1 — unique: una persona puede ser como máximo un empleado.
            $table->foreignId('persona_id')->unique()
                ->constrained('personas')->restrictOnDelete();
            // 1:N — sin unique: un cargo puede tener muchos empleados.
            $table->foreignId('cargo_id')
                ->constrained('cargos')->restrictOnDelete();
            $table->date('fecha_contratacion');
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleados');
    }
};
