<?php

namespace Tests\Feature\Rutas;

use App\Models\Ruta;
use App\Models\RutaEmpleado;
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
        $this->postJson('/api/rutas', $this->datos())->assertJsonPath('data.codigo', 'RUT-000002');
    }

    public function test_valida_personal_y_fecha(): void
    {
        Sanctum::actingAs($this->usuario);
        $fila = fn ($empleado, $rol) => ['empleado_id' => $empleado->id, 'rol_ruta_id' => $rol->id];

        $casos = [
            'vehiculo_id' => ['vehiculo_id' => 999],
            'fecha' => ['fecha' => today()->subDay()->toDateString()],
            'personal' => ['personal' => []],
            'personal.0.empleado_id' => ['personal' => [['rol_ruta_id' => $this->conductor->id]]],
            'personal.1.empleado_id' => ['personal' => [$fila($this->rosa, $this->conductor), $fila($this->rosa, $this->ayudante)]],
        ];
        foreach ($casos as $campo => $cambios) {
            $this->postJson('/api/rutas', $this->datos($cambios))->assertStatus(422)->assertJsonValidationErrors($campo);
        }

        // Ni cero ni dos conductores.
        foreach ([[$this->ayudante, $this->ayudante], [$this->conductor, $this->conductor]] as [$a, $b]) {
            $this->postJson('/api/rutas', $this->datos(['personal' => [$fila($this->rosa, $a), $fila($this->kevin, $b)]]))
                ->assertStatus(422)->assertJsonValidationErrors(['personal' => 'exactamente un conductor']);
        }
        $this->assertSame(0, Ruta::count());
    }

    public function test_actualizar_reemplaza_el_personal_y_permite_que_alguien_vuelva(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->crear();
        $soloRosa = ['personal' => [['empleado_id' => $this->rosa->id, 'rol_ruta_id' => $this->conductor->id]]];

        $this->putJson("/api/rutas/$id", $this->datos($soloRosa + ['vehiculo_id' => $this->pickup->id]))
            ->assertOk()->assertJsonCount(1, 'data.personal')->assertJsonPath('data.vehiculo.placa', 'HAA2222');
        $this->assertSame($this->usuario->id, RutaEmpleado::onlyTrashed()->sole()->deleted_by);

        // unique(ruta_id, empleado_id) incluye la papelera: Kevin regresa como conductor sin duplicarse.
        $this->putJson("/api/rutas/$id", $this->datos(['personal' => [
            ['empleado_id' => $this->kevin->id, 'rol_ruta_id' => $this->conductor->id],
            ['empleado_id' => $this->rosa->id, 'rol_ruta_id' => $this->ayudante->id],
        ]]))->assertOk()->assertJsonPath('data.personal.0.empleado_id', $this->kevin->id)->assertJsonCount(2, 'data.personal');
        $this->assertSame(2, RutaEmpleado::withTrashed()->count());
        $this->assertNull(RutaEmpleado::where('empleado_id', $this->kevin->id)->sole()->deleted_by);
    }

    public function test_ciclo_iniciar_y_finalizar_registra_las_horas(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->crear();

        $this->postJson("/api/rutas/$id/finalizar")->assertStatus(422)->assertJsonValidationErrors('ruta');
        $this->postJson("/api/rutas/$id/iniciar")->assertOk()->assertJsonPath('data.estado.nombre', 'En curso')
            ->assertJsonPath('data.hora_salida', today()->setTime(20, 0)->toIso8601String());

        $this->postJson("/api/rutas/$id/iniciar")->assertStatus(422);
        $this->postJson("/api/rutas/$id/cancelar")->assertStatus(422);
        $this->putJson("/api/rutas/$id", $this->datos())->assertStatus(422)->assertJsonValidationErrors('ruta');
        $this->deleteJson("/api/rutas/$id")->assertStatus(422);

        $this->travel(2)->hours();
        $this->postJson("/api/rutas/$id/finalizar")->assertOk()->assertJsonPath('data.estado.nombre', 'Finalizada');
        $this->assertTrue(Ruta::find($id)->hora_regreso->greaterThan(Ruta::find($id)->hora_salida));
        $this->deleteJson("/api/rutas/$id")->assertStatus(422);
    }

    public function test_no_inicia_otro_dia_ni_con_vehiculo_o_empleado_ocupado(): void
    {
        Sanctum::actingAs($this->usuario);
        $futura = $this->crear(['fecha' => today()->addDay()->toDateString()]);
        $this->postJson("/api/rutas/$futura/iniciar")->assertStatus(422)->assertJsonValidationErrors(['ruta' => 'Cambie la fecha']);

        $primera = $this->crear(['personal' => [['empleado_id' => $this->rosa->id, 'rol_ruta_id' => $this->conductor->id]]]);
        $mismoVehiculo = $this->crear(['personal' => [['empleado_id' => $this->kevin->id, 'rol_ruta_id' => $this->conductor->id]]]);
        $mismoEmpleado = $this->crear(['vehiculo_id' => $this->pickup->id]);

        $this->postJson("/api/rutas/$primera/iniciar")->assertOk();
        $this->postJson("/api/rutas/$mismoVehiculo/iniciar")->assertStatus(422)->assertJsonValidationErrors(['ruta' => 'el vehículo ya está']);
        $this->postJson("/api/rutas/$mismoEmpleado/iniciar")->assertStatus(422)->assertJsonValidationErrors(['ruta' => 'ya está en otra ruta']);

        $this->postJson("/api/rutas/$primera/finalizar")->assertOk();
        $this->postJson("/api/rutas/$mismoVehiculo/iniciar")->assertOk();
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
            'personal' => [['empleado_id' => $this->kevin->id, 'rol_ruta_id' => $this->conductor->id]]]);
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
        $this->getJson('/api/rutas/catalogos')->assertOk()->assertJsonCount(4, 'data.estados')->assertJsonCount(2, 'data.vehiculos');
    }
}
