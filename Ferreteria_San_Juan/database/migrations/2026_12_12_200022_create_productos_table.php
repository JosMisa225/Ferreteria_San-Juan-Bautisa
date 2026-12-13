<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->foreignId('categoria_id')
                ->constrained('categorias')->restrictOnDelete();
            // null en productos genéricos (arena, bloque)
            $table->foreignId('marca_id')->nullable()
                ->constrained('marcas')->restrictOnDelete();
            $table->string('modelo', 50)->nullable();
            $table->string('medida', 50)->nullable();
            $table->foreignId('unidad_medida_id')
                ->constrained('unidades_medida')->restrictOnDelete();
            $table->foreignId('estado_producto_id')
                ->constrained('estados_producto')->restrictOnDelete();
            $table->decimal('precio_venta', 10, 2);
            // Saldo actual: se actualiza junto con movimientos_inventario
            $table->decimal('existencia', 12, 2)->default(0);
            $table->decimal('existencia_minima', 12, 2)->default(0);
            // Ruta de la foto en storage/app/private (null: sin foto)
            $table->string('imagen', 255)->nullable();
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
