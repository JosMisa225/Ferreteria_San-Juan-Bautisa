<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facturas', function (Blueprint $table) {
            $table->id();
            // 1:1 — una venta tiene como máximo una factura
            $table->foreignId('venta_id')->unique()
                ->constrained('ventas')->restrictOnDelete();
            $table->foreignId('cai_id')
                ->constrained('cai')->restrictOnDelete();
            $table->integer('correlativo');
            $table->dateTime('fecha_emision');
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['cai_id', 'correlativo'], 'uq_factura_cai_correlativo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facturas');
    }
};
