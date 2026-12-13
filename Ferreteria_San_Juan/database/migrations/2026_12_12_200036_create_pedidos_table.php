<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->foreignId('cliente_id')
                ->constrained('clientes')->restrictOnDelete();
            $table->foreignId('tipo_entrega_id')
                ->constrained('tipos_entrega')->restrictOnDelete();
            // quién registró el pedido
            $table->foreignId('empleado_id')
                ->constrained('empleados')->restrictOnDelete();
            $table->foreignId('estado_pedido_id')
                ->constrained('estados_pedido')->restrictOnDelete();
            // N:1 — una venta puede pagarse en varias entregas
            $table->foreignId('venta_id')->nullable()
                ->constrained('ventas')->restrictOnDelete();
            // true = entrega una venta ya pagada en la tienda (lo pone el sistema;
            // su inventario salió al vender). false = encargo que se paga al recibir.
            $table->boolean('desde_venta')->default(false);
            // solo si se paga contra entrega
            $table->foreignId('metodo_pago_id')->nullable()
                ->constrained('metodos_pago')->restrictOnDelete();
            // en efectivo: con cuánto pagará, para que el repartidor lleve cambio
            $table->decimal('paga_con', 12, 2)->nullable();
            // null si es retiro en tienda
            $table->foreignId('direccion_cliente_id')->nullable()
                ->constrained('direcciones_cliente')->restrictOnDelete();
            $table->foreignId('ruta_id')->nullable()
                ->constrained('rutas')->restrictOnDelete();
            $table->dateTime('fecha');
            $table->dateTime('fecha_entrega_estimada')->nullable();
            $table->dateTime('fecha_entrega')->nullable();
            $table->decimal('costo_envio', 10, 2)->default(0);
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
        Schema::dropIfExists('pedidos');
    }
};
