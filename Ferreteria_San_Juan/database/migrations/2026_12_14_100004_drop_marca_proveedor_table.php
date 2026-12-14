<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Las marcas ya no se relacionan con los proveedores: solo se usan en los
 * productos, y el proveedor surte por categoría (categoria_proveedor).
 * Se elimina el pivote marca_proveedor con lo que tenía.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('marca_proveedor');
    }

    /** Vuelve la tabla vacía: qué marcas distribuía cada proveedor no se recupera. */
    public function down(): void
    {
        Schema::create('marca_proveedor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')->constrained('proveedores')->cascadeOnDelete();
            $table->foreignId('marca_id')->constrained('marcas')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['proveedor_id', 'marca_id']);
        });
    }
};
