<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1:1 con ventas: solo existe si la venta se anuló. Quién anuló y cuándo
        // son created_by y created_at (auditoría), así no se repiten columnas.
        Schema::create('anulaciones_venta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->unique()
                ->constrained('ventas')->restrictOnDelete();
            $table->string('motivo', 255);
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anulaciones_venta');
    }
};
