<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qué categorías de productos surte cada proveedor (N:M).
 * Proveedor 1..N Categoria: mínimo una (regla de la aplicación).
 * Categoria 0..N Proveedor.
 *
 * Pivote simple (excepción explícita a ModelBase): sin auditoría ni papelera.
 * Quién cambió las categorías queda en updated_by del proveedor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categoria_proveedor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')
                ->constrained('proveedores')->cascadeOnDelete();
            $table->foreignId('categoria_id')
                ->constrained('categorias')->restrictOnDelete();
            $table->timestamps();
            // una categoría aparece una sola vez por proveedor
            $table->unique(['proveedor_id', 'categoria_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categoria_proveedor');
    }
};
