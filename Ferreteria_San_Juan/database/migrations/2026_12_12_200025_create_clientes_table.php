<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            // 1:1 — cliente natural o jurídico, exactamente uno (CHECK)
            $table->foreignId('persona_id')->nullable()->unique()
                ->constrained('personas')->restrictOnDelete();
            $table->foreignId('empresa_id')->nullable()->unique()
                ->constrained('empresas')->restrictOnDelete();
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Reglas CHECK (MySQL 8 las aplica). SQLite de pruebas no admite añadirlas con ALTER TABLE.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE clientes ADD CONSTRAINT chk_clientes_un_tipo CHECK ((persona_id IS NULL) <> (empresa_id IS NULL))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
