<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_movimiento', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60)->unique();
            // entrada = suma al stock, salida = resta
            $table->enum('naturaleza', ['entrada', 'salida']);
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_movimiento');
    }
};
