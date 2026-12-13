<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qué marcas distribuye cada proveedor (N:M).
 * Proveedor 0..N Marca (opcional: hay proveedores de productos sin marca, como la arena).
 * Marca 0..N Proveedor.
 *
 * Pivote simple, igual que categoria_proveedor: sin auditoría ni papelera.
 * Quién cambió las marcas queda en updated_by del proveedor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marca_proveedor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')
                ->constrained('proveedores')->cascadeOnDelete();
            $table->foreignId('marca_id')
                ->constrained('marcas')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['proveedor_id', 'marca_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marca_proveedor');
    }
};
