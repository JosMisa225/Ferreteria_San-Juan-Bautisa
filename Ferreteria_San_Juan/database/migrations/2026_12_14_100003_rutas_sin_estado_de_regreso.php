<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ya no existe el estado de ruta «De regreso»: bodega marca cada pedido cuando el
 * personal ya regresó y, con el último, la ruta se finaliza sola. Las rutas que
 * estaban de regreso quedan Finalizadas, con la hora de regreso del último pedido
 * marcado. Luego se borra el estado. En una base nueva no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        $deRegreso = DB::table('estados_ruta')->where('nombre', 'De regreso')->value('id');
        if ($deRegreso === null) {
            return;
        }
        $finalizada = DB::table('estados_ruta')->where('nombre', 'Finalizada')->value('id');

        foreach (DB::table('rutas')->where('estado_ruta_id', $deRegreso)->get(['id', 'hora_regreso', 'updated_at']) as $ruta) {
            $ultimo = DB::table('entregas_ruta')->where('ruta_id', $ruta->id)->max('fecha_resultado');
            DB::table('rutas')->where('id', $ruta->id)->update([
                'estado_ruta_id' => $finalizada,
                'hora_regreso' => $ruta->hora_regreso ?? $ultimo ?? $ruta->updated_at,
            ]);
        }
        DB::table('estados_ruta')->where('id', $deRegreso)->delete();
    }

    public function down(): void
    {
        // Solo vuelve el estado; las rutas ya finalizadas siguen así.
        $admin = DB::table('users')->orderBy('id')->value('id');
        if ($admin !== null && ! DB::table('estados_ruta')->where('nombre', 'De regreso')->exists()) {
            DB::table('estados_ruta')->insert(['nombre' => 'De regreso', 'created_by' => $admin, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
};
