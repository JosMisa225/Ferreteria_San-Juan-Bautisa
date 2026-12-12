<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telefonos', function (Blueprint $table) {
            $table->id();
            // 1:N — exactamente uno de persona_id / empresa_id (CHECK)
            $table->foreignId('persona_id')->nullable()
                ->constrained('personas')->restrictOnDelete();
            $table->foreignId('empresa_id')->nullable()
                ->constrained('empresas')->restrictOnDelete();
            $table->string('numero', 20);
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Reglas CHECK (MySQL 8 las aplica). SQLite de pruebas no admite añadirlas con ALTER TABLE.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE telefonos ADD CONSTRAINT chk_telefonos_un_dueno CHECK ((persona_id IS NULL) <> (empresa_id IS NULL))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('telefonos');
    }
};
