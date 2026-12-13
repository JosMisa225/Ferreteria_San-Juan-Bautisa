<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cada viaje de un pedido en una ruta (entidad de asociación Ruta N:M Pedido).
 *
 * Reemplaza a pedidos.ruta_id: un pedido que no se pudo entregar («No recibido»)
 * puede salir después en otra ruta, y cada ruta conserva lo que llevó y cómo
 * terminó cada entrega. La ruta actual de un pedido es su último viaje.
 *
 *   estado_pedido_id: resultado del viaje (Entregado o No recibido); null mientras
 *                     el pedido está asignado o va en camino.
 *   fecha_resultado:  cuándo el repartidor o conductor marcó el resultado.
 *   observacion:      por qué no se recibió (opcional).
 *   Quién lo asignó: created_by; quién marcó el resultado: updated_by (ModelBase).
 *
 * También agrega los estados «No recibido» (pedido), «De regreso» (ruta) y el
 * papel «Ayudante» en una ruta. En una base nueva los crea CatalogosSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entregas_ruta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ruta_id')->constrained('rutas')->restrictOnDelete();
            $table->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
            $table->foreignId('estado_pedido_id')->nullable()
                ->constrained('estados_pedido')->restrictOnDelete();
            $table->dateTime('fecha_resultado')->nullable();
            $table->string('observacion', 255)->nullable();
            $table->integer('created_by');
            $table->integer('deleted_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            // un pedido viaja una sola vez en cada ruta
            $table->unique(['ruta_id', 'pedido_id']);
        });

        $admin = DB::table('users')->orderBy('id')->value('id');
        if ($admin !== null) {
            foreach ([['estados_pedido', 'No recibido'], ['estados_ruta', 'De regreso'], ['roles_ruta', 'Ayudante']] as [$tabla, $nombre]) {
                if (! DB::table($tabla)->where('nombre', $nombre)->exists()) {
                    DB::table($tabla)->insert(['nombre' => $nombre, 'created_by' => $admin, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }

        // Los pedidos que ya tenían ruta pasan a tener su viaje en entregas_ruta.
        $entregado = DB::table('estados_pedido')->where('nombre', 'Entregado')->value('id');
        foreach (DB::table('pedidos')->whereNotNull('ruta_id')->get() as $pedido) {
            $llego = $pedido->estado_pedido_id === $entregado;
            DB::table('entregas_ruta')->insert([
                'ruta_id' => $pedido->ruta_id,
                'pedido_id' => $pedido->id,
                'estado_pedido_id' => $llego ? $entregado : null,
                'fecha_resultado' => $llego ? $pedido->fecha_entrega : null,
                'created_by' => $pedido->updated_by ?? $pedido->created_by,
                'updated_by' => $llego ? ($pedido->updated_by ?? $pedido->created_by) : null,
                'created_at' => $pedido->updated_at ?? now(),
                'updated_at' => $pedido->updated_at ?? now(),
                'deleted_at' => $pedido->deleted_at,
                'deleted_by' => $pedido->deleted_at ? $pedido->deleted_by : null,
            ]);
        }

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ruta_id');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->foreignId('ruta_id')->nullable()->after('direccion_cliente_id')
                ->constrained('rutas')->restrictOnDelete();
        });
        foreach (DB::table('entregas_ruta')->whereNull('deleted_at')->orderBy('id')->get() as $entrega) {
            DB::table('pedidos')->where('id', $entrega->pedido_id)->update(['ruta_id' => $entrega->ruta_id]);
        }
        Schema::dropIfExists('entregas_ruta');
    }
};
