<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')
                ->constrained('productos')->restrictOnDelete();
            $table->foreignId('tipo_movimiento_id')
                ->constrained('tipos_movimiento')->restrictOnDelete();
            $table->foreignId('empleado_id')
                ->constrained('empleados')->restrictOnDelete();
            // Siempre positiva: la naturaleza del tipo indica si suma o resta
            $table->decimal('cantidad', 12, 2);
            // Origen: como máximo uno de compra / venta / pedido (ninguno = ajuste)
            $table->foreignId('compra_id')->nullable()
                ->constrained('compras')->restrictOnDelete();
            $table->foreignId('venta_id')->nullable()
                ->constrained('ventas')->restrictOnDelete();
            $table->foreignId('pedido_id')->nullable()
                ->constrained('pedidos')->restrictOnDelete();
            $table->string('observacion', 255)->nullable();
            $table->dateTime('fecha');
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Reglas CHECK (MySQL 8 las aplica). SQLite de pruebas no admite añadirlas con ALTER TABLE.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE movimientos_inventario ADD CONSTRAINT chk_movimientos_un_origen CHECK ((compra_id IS NOT NULL) + (venta_id IS NOT NULL) + (pedido_id IS NOT NULL) <= 1)');
            DB::statement('ALTER TABLE movimientos_inventario ADD CONSTRAINT chk_movimientos_cantidad_positiva CHECK (cantidad > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_inventario');
    }
};
