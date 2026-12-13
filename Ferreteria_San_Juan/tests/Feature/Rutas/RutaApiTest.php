<?php

namespace Tests\Feature\Rutas;

use App\Models\Rol;
use App\Models\Ruta;
use App\Models\RutaEmpleado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RutaApiTest extends TestCase
{
    use ConRutas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararRutas();
    }

    private function crear(array $cambios = []): int
    {
        return $this->postJson('/api/rutas', $this->datos($cambios))->assertCreated()->json('data.id');
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/rutas')->assertStatus(401);
        $this->getJson('/api/rutas/catalogos')->assertStatus(401);
        $this->postJson('/api/rutas', $this->datos())->assertStatus(401);
        $this->postJson('/api/rutas/1/iniciar')->assertStatus(401);
        $this->assertSame(0, Ruta::count());
    }

    public function test_crea_programada_con_codigo_y_auditoria_e_ignora_campos_del_servidor(): void
    {
        Sanctum::actingAs($this->usuario);

        $this->postJson('/api/rutas', $this->datos([
            'codigo' => 'X', 'estado_ruta_id' => 3, 'hora_salida' => '2020-01-01 00:00:00', 'created_by' => 999,
        ]))->assertCreated()
            ->assertJsonPath('data.codigo', 'RUT-000001')
            ->assertJsonPath('data.estado.nombre', 'Programada')
            ->assertJsonPath('data.hora_salida', null)
            ->assertJsonPath('data.created_by', $this->usuario->id)
            ->assertJsonPath('data.personal.0.rol.nombre', 'Conductor')
            ->assertJsonCount(2, 'data.personal');

        $this->assertSame(2, RutaEmpleado::where('created_by', $this->usuario->id)->count());
        $this->postJson('/api/rutas', $this->datos(['fecha' => today()->addDay()->toDateString()]))->assertJsonPath('data.codigo', 'RUT-000002');
    }

    public function test_valida_conductor_repartidores_por_cargo_y_fecha(): void
    {
        Sanctum::actingAs($this->usuario);

        $casos = [
            'vehiculo_id' => ['vehiculo_id' => 999],
            'fecha' => ['fecha' => today()->subDay()->toDateString()],
            'conductor_id' => ['conductor_id' => 999],
            'repartidores' => ['repartidores' => array_fill(0, 5, $this->kevin->id)],
            'repartidores.1' => ['repartidores' => [$this->kevin->id, $this->kevin->id]],
        ];
        foreach ($casos as $campo => $cambios) {
            $this->postJson('/api/rutas', $this->datos($cambios))->assertStatus(422)->assertJsonValidationErrors($campo);
        }

        // El cargo decide el papel: Kevin (repartidor) no maneja y Marvin (conductor) no va de repartidor.
        $this->postJson('/api/rutas', $this->datos(['conductor_id' => $this->kevin->id]))
            ->assertStatus(422)->assertJsonValidationErrors(['conductor_id' => 'cargo Conductor']);
        $this->postJson('/api/rutas', $this->datos(['repartidores' => [$this->marvin->id]]))
            ->assertStatus(422)->assertJsonValidationErrors(['repartidores.0' => 'cargo Repartidor']);
        $this->postJson('/api/rutas', $this->datos(['conductor_id' => $this->rosa->id, 'repartidores' => [$this->rosa->id]]))
            ->assertStatus(422)->assertJsonValidationErrors('repartidores.0');
        $this->assertSame(0, Ruta::count());
    }

    public function test_actualizar_reemplaza_el_personal_y_permite_que_alguien_vuelva(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->crear();

        $this->putJson("/api/rutas/$id", $this->datos(['repartidores' => [$this->elvin->id], 'vehiculo_id' => $this->pickup->id]))
            ->assertOk()->assertJsonCount(2, 'data.personal')->assertJsonPath('data.vehiculo.placa', 'HAA2222');
        $this->assertSame($this->usuario->id, RutaEmpleado::onlyTrashed()->sole()->deleted_by);

        // unique(ruta_id, empleado_id) incluye la papelera: Kevin regresa sin duplicarse.
        // Guardar la misma ruta no choca consigo misma en la revisión de disponibilidad.
        $this->putJson("/api/rutas/$id", $this->datos())->assertOk()
            ->assertJsonPath('data.personal.0.rol.nombre', 'Conductor')
            ->assertJsonPath('data.personal.1.empleado_id', $this->kevin->id)->assertJsonCount(2, 'data.personal');
        $this->assertSame(3, RutaEmpleado::withTrashed()->count());
        $this->assertNull(RutaEmpleado::where('empleado_id', $this->kevin->id)->sole()->deleted_by);
    }

    public function test_sin_conductor_o_sin_repartidor_no_se_programa(): void
    {
        Sanctum::actingAs($this->usuario);
        $this->postJson('/api/rutas', $this->datos(['conductor_id' => null]))
            ->assertStatus(422)->assertJsonValidationErrors(['conductor_id' => 'sin conductor no hay viaje']);
        $this->postJson('/api/rutas', $this->datos(['repartidores' => []]))
            ->assertStatus(422)->assertJsonValidationErrors(['repartidores' => 'no sale solo']);
        $id = $this->crear();
        $this->putJson("/api/rutas/$id", $this->datos(['repartidores' => []]))->assertStatus(422)->assertJsonValidationErrors('repartidores');

        $this->postJson("/api/rutas/$id/iniciar")->assertStatus(422)->assertJsonValidationErrors(['ruta' => 'no lleva ningún pedido']);
        $this->conPedido($id);
        $this->postJson("/api/rutas/$id/iniciar")->assertOk()->assertJsonPath('data.estado.nombre', 'En curso');
    }

    public function test_ciclo_iniciar_y_finalizar_registra_las_horas(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->crear();
        $pedidos = [$this->conPedido($id)->id, $this->conPedido($id)->id];

        $this->postJson("/api/rutas/$id/finalizar")->assertStatus(422)->assertJsonValidationErrors('ruta');
        $this->postJson("/api/rutas/$id/iniciar")->assertOk()->assertJsonPath('data.estado.nombre', 'En curso')
            ->assertJsonPath('data.hora_salida', today()->setTime(20, 0)->toIso8601String());

        $this->postJson("/api/rutas/$id/iniciar")->assertStatus(422);
        $this->postJson("/api/rutas/$id/cancelar")->assertStatus(422);
        $this->putJson("/api/rutas/$id", $this->datos())->assertStatus(422)->assertJsonValidationErrors('ruta');
        $this->deleteJson("/api/rutas/$id")->assertStatus(422);

        // Sigue en curso hasta que se marque el último pedido; entonces viene de regreso.
        $this->travel(1)->hours();
        $this->postJson("/api/pedidos/{$pedidos[0]}/no-recibido")->assertForbidden(); // lo marca el repartidor
        Sanctum::actingAs($this->repartidor());
        $this->postJson("/api/pedidos/{$pedidos[0]}/no-recibido")->assertOk();
        Sanctum::actingAs($this->usuario);
        $this->postJson("/api/rutas/$id/finalizar")->assertStatus(422)->assertJsonValidationErrors(['ruta' => 'PED-000002']);
        Sanctum::actingAs($this->repartidor());
        $this->postJson("/api/pedidos/{$pedidos[1]}/no-recibido")->assertOk();
        Sanctum::actingAs($this->usuario);
        $this->getJson("/api/rutas/$id")->assertJsonPath('data.estado.nombre', 'De regreso')->assertJsonCount(2, 'data.entregas');

        $this->travel(1)->hours();
        $this->postJson("/api/rutas/$id/finalizar")->assertOk()->assertJsonPath('data.estado.nombre', 'Finalizada');
        $this->assertTrue(Ruta::find($id)->hora_regreso->greaterThan(Ruta::find($id)->hora_salida));
        $this->deleteJson("/api/rutas/$id")->assertStatus(422);
    }

    public function test_vehiculo_y_personal_no_van_en_dos_rutas_abiertas_el_mismo_dia(): void
    {
        Sanctum::actingAs($this->usuario);
        $futura = $this->crear(['fecha' => today()->addDay()->toDateString()]);
        $this->postJson("/api/rutas/$futura/iniciar")->assertStatus(422)->assertJsonValidationErrors(['ruta' => 'Cambie la fecha']);

        $primera = $this->crear(); // hoy: camión, Rosa y Kevin
        $this->postJson('/api/rutas', $this->datos(['conductor_id' => $this->marvin->id, 'repartidores' => [$this->elvin->id]]))
            ->assertStatus(422)->assertJsonValidationErrors(['vehiculo_id' => 'RUT-000002']);
        $this->postJson('/api/rutas', $this->datos(['vehiculo_id' => $this->pickup->id, 'repartidores' => [$this->elvin->id]]))
            ->assertStatus(422)->assertJsonValidationErrors(['conductor_id' => 'ya va en la ruta RUT-000002']);
        $this->postJson('/api/rutas', $this->datos(['vehiculo_id' => $this->pickup->id, 'conductor_id' => $this->marvin->id]))
            ->assertStatus(422)->assertJsonValidationErrors(['repartidores' => 'Ya van en otra ruta']);

        // La disponibilidad del día lo muestra; la ruta que se edita no cuenta.
        $this->getJson('/api/rutas/catalogos?fecha='.today()->toDateString())->assertOk()
            ->assertJsonPath('data.vehiculos.0.ocupado', 'RUT-000002')
            ->assertJsonPath('data.conductores', fn ($c) => collect($c)->firstWhere('id', $this->rosa->id)['ocupado'] === 'RUT-000002')
            ->assertJsonPath('data.repartidores', fn ($r) => collect($r)->firstWhere('id', $this->kevin->id)['ocupado'] === 'RUT-000002');
        $this->getJson('/api/rutas/catalogos?fecha='.today()->toDateString()."&ruta_id=$primera")
            ->assertJsonPath('data.vehiculos.0.ocupado', null);

        $this->crear(['vehiculo_id' => $this->pickup->id, 'conductor_id' => $this->marvin->id, 'repartidores' => [$this->elvin->id]]);

        // Cancelada, la ruta ya no ocupa a nadie.
        $this->postJson("/api/rutas/$primera/cancelar")->assertOk();
        $this->crear();
    }

    public function test_vehiculo_y_empleado_con_ruta_abierta_no_se_eliminan(): void
    {
        $admin = $this->administrador();
        Sanctum::actingAs($admin);
        $id = $this->crear();

        $this->deleteJson("/api/vehiculos/{$this->camion->id}")->assertStatus(422)->assertJsonValidationErrors('vehiculo');
        $this->deleteJson("/api/empleados/{$this->kevin->id}")->assertStatus(422)->assertJsonValidationErrors('empleado');

        $this->postJson("/api/rutas/$id/cancelar")->assertOk();
        $this->deleteJson("/api/rutas/$id")->assertNoContent();
        $this->deleteJson("/api/vehiculos/{$this->camion->id}")->assertNoContent();
        $this->deleteJson("/api/empleados/{$this->kevin->id}")->assertNoContent();

        // Con su vehículo de baja, la ruta no se restaura.
        $this->postJson("/api/rutas/$id/restaurar")->assertStatus(422)->assertJsonValidationErrors('ruta');
        $this->assertSame($admin->id, Ruta::onlyTrashed()->sole()->deleted_by);
    }

    public function test_elimina_restaura_y_404(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->crear();
        $this->deleteJson("/api/rutas/$id")->assertNoContent();
        $this->getJson("/api/rutas/$id")->assertNotFound();
        $this->getJson('/api/rutas?ver=eliminados')->assertJsonCount(1, 'data');
        $this->postJson("/api/rutas/$id/restaurar")->assertOk()->assertJsonPath('data.deleted_by', null);
        $this->postJson('/api/rutas/999/iniciar')->assertNotFound();
    }

    public function test_busca_filtra_y_pagina(): void
    {
        Sanctum::actingAs($this->usuario);
        $this->crear();
        $this->crear(['vehiculo_id' => $this->pickup->id, 'observacion' => 'Zona sur', 'fecha' => today()->addDays(5)->toDateString(),
            'conductor_id' => $this->marvin->id, 'repartidores' => [$this->elvin->id]]);
        $total = fn (array $filtros) => $this->getJson('/api/rutas?'.http_build_query($filtros))->assertOk()->json('meta.total');

        $this->assertSame(2, $total([]));
        $this->assertSame(1, $total(['q' => 'RUT-000002']));
        $this->assertSame(1, $total(['q' => 'haa1111 norte']));
        $this->assertSame(1, $total(['q' => 'sur']));
        $this->assertSame(1, $total(['vehiculo_id' => $this->pickup->id]));
        $this->assertSame(1, $total(['fecha_desde' => today()->addDay()->toDateString()]));
        $this->assertSame(1, $total(['fecha_hasta' => today()->toDateString()]));
        $this->assertSame(0, $total(['estado_ruta_id' => 2]));
        $this->getJson('/api/rutas?per_page=7')->assertStatus(422);
        $this->getJson('/api/rutas/catalogos')->assertOk()->assertJsonCount(5, 'data.estados')->assertJsonCount(2, 'data.vehiculos');
    }

    public function test_el_repartidor_solo_ve_sus_rutas_y_sus_pedidos(): void
    {
        Sanctum::actingAs($this->usuario);
        $suya = $this->crear(); // Rosa conduce, Kevin reparte
        $ajena = $this->crear(['vehiculo_id' => $this->pickup->id, 'conductor_id' => $this->marvin->id, 'repartidores' => [$this->elvin->id]]);

        $kevin = User::where('empleado_id', $this->kevin->id)->firstOrFail();
        $this->comoActor(fn () => $kevin->update(['rol_id' => Rol::firstOrCreate(['nombre' => Rol::REPARTIDOR])->id]));
        Sanctum::actingAs($kevin->fresh());

        $this->getJson('/api/rutas')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $suya);
        $this->getJson("/api/rutas/$suya")->assertOk();
        $this->getJson("/api/rutas/$ajena")->assertNotFound();
        $this->postJson('/api/rutas', $this->datos())->assertForbidden();
        $this->getJson('/api/productos')->assertForbidden();
        $this->getJson('/api/pedidos')->assertForbidden(); // ve los pedidos desde su ruta
    }
}
