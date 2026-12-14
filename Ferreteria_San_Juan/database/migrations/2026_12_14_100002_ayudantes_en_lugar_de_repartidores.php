<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ya no existe el cargo «Repartidor»: los ayudantes se quedan en bodega o salen
 * en las rutas a entregar. Los empleados con cargo Repartidor pasan a Ayudante y,
 * en las rutas (también las pasadas), el papel «Repartidor» pasa a «Ayudante».
 * Luego se borran el cargo y el papel, que ya nadie usa.
 * En una base nueva no hace nada: los catálogos ya vienen sin ellos.
 */
return new class extends Migration
{
    public function up(): void
    {
        $admin = DB::table('users')->orderBy('id')->value('id');
        if ($admin === null) {
            return;
        }

        $this->fusionar('cargos', 'empleados', 'cargo_id', $admin);
        $this->fusionar('roles_ruta', 'ruta_empleados', 'rol_ruta_id', $admin);
    }

    public function down(): void
    {
        $admin = DB::table('users')->orderBy('id')->value('id');
        if ($admin === null) {
            return;
        }

        // Solo vuelven los registros del catálogo; a quién se reasignó no se puede deshacer.
        foreach (['cargos', 'roles_ruta'] as $tabla) {
            if (! DB::table($tabla)->where('nombre', 'Repartidor')->exists()) {
                DB::table($tabla)->insert(['nombre' => 'Repartidor', 'created_by' => $admin, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    /** Pasa todo lo que apunta a «Repartidor» hacia «Ayudante» y borra «Repartidor». */
    private function fusionar(string $catalogo, string $tabla, string $columna, int $admin): void
    {
        $repartidor = DB::table($catalogo)->where('nombre', 'Repartidor')->value('id');
        if ($repartidor === null) {
            return;
        }

        $ayudante = DB::table($catalogo)->where('nombre', 'Ayudante')->value('id')
            ?? DB::table($catalogo)->insertGetId(['nombre' => 'Ayudante', 'created_by' => $admin, 'created_at' => now(), 'updated_at' => now()]);
        DB::table($catalogo)->where('id', $ayudante)->update(['deleted_at' => null, 'deleted_by' => null]);

        DB::table($tabla)->where($columna, $repartidor)->update([$columna => $ayudante]);
        DB::table($catalogo)->where('id', $repartidor)->delete();
    }
};
