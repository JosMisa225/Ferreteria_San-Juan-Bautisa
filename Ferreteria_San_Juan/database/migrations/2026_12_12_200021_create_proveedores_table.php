<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();
            // 1:1 — una empresa es como máximo un proveedor
            $table->foreignId('empresa_id')->unique()
                ->constrained('empresas')->restrictOnDelete();
            // nombre del agente de ventas o de quien atiende (opcional)
            $table->string('contacto', 100)->nullable();
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proveedores');
    }
};
