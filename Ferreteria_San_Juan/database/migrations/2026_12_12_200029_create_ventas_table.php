<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            // null = consumidor final
            $table->foreignId('cliente_id')->nullable()
                ->constrained('clientes')->restrictOnDelete();
            $table->foreignId('empleado_id')
                ->constrained('empleados')->restrictOnDelete();
            $table->foreignId('metodo_pago_id')
                ->constrained('metodos_pago')->restrictOnDelete();
            $table->foreignId('estado_venta_id')
                ->constrained('estados_venta')->restrictOnDelete();
            // 1:1 — una cotización se convierte como máximo en una venta
            $table->foreignId('cotizacion_id')->nullable()->unique()
                ->constrained('cotizaciones')->restrictOnDelete();
            $table->dateTime('fecha');
            // Montos fiscales congelados al facturar
            $table->decimal('subtotal', 12, 2);
            $table->decimal('impuesto', 12, 2);
            $table->decimal('total', 12, 2);
            // Cobro: en efectivo, con cuánto pagó (cambio = monto_recibido − total);
            // con tarjeta o transferencia, el número del voucher o de la transferencia.
            $table->decimal('monto_recibido', 12, 2)->nullable();
            $table->string('referencia_pago', 60)->nullable();
            $table->string('observacion', 255)->nullable();
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};
