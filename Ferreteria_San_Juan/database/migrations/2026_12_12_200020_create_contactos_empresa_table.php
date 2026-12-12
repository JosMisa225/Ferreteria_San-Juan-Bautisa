<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contactos_empresa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')
                ->constrained('empresas')->restrictOnDelete();
            $table->foreignId('persona_id')
                ->constrained('personas')->restrictOnDelete();
            $table->foreignId('cargo_contacto_id')
                ->constrained('cargos_contacto')->restrictOnDelete();
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['empresa_id', 'persona_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contactos_empresa');
    }
};
