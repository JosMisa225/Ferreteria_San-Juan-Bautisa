<?php

namespace Tests\Feature\Rutas;

use App\Models\EstadoRuta;
use App\Models\Ruta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Una ruta que estaba «De regreso» queda Finalizada y el estado desaparece. */
class SinEstadoDeRegresoMigracionTest extends TestCase
{
    use ConRutas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararRutas();
    }

    public function test_las_rutas_de_regreso_quedan_finalizadas(): void
    {
        $this->actingAs($this->usuario)->post(route('rutas.store'), $this->datos())->assertSessionHasNoErrors();
        $id = Ruta::sole()->id;
        $deRegreso = DB::table('estados_ruta')->insertGetId(['nombre' => 'De regreso', 'created_by' => $this->usuario->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('rutas')->where('id', $id)->update(['estado_ruta_id' => $deRegreso, 'hora_salida' => now()->subHours(3)]);
        $pedido = $this->conPedido($id);
        DB::table('entregas_ruta')->where('pedido_id', $pedido->id)->update(['fecha_resultado' => now()->subHour()->startOfSecond()]);

        $migracion = require database_path('migrations/2026_12_14_100003_rutas_sin_estado_de_regreso.php');
        $migracion->up();
        $migracion->up(); // se puede repetir

        $ruta = Ruta::with('estado')->find($id);
        $this->assertSame('Finalizada', $ruta->estado->nombre);
        $this->assertEquals(now()->subHour()->startOfSecond(), $ruta->hora_regreso);
        $this->assertFalse(EstadoRuta::withTrashed()->where('nombre', 'De regreso')->exists());
    }
}
