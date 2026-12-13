<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')
                ->constrained('proveedores')->restrictOnDelete();
            // quién recibió la mercadería
            $table->foreignId('empleado_id')
                ->constrained('empleados')->restrictOnDelete();
            $table->string('numero_factura_proveedor', 19); // formato SAR 000-001-01-00001234
            $table->dateTime('fecha');
            $table->string('observacion', 255)->nullable();
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['proveedor_id', 'numero_factura_proveedor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};
