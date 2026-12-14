<?php

namespace Tests\Feature\Vehiculos;

use App\Models\MarcaVehiculo;
use App\Models\ModeloVehiculo;
use App\Models\TipoVehiculo;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VehiculoApiTest extends TestCase
{
    use RefreshDatabase;

    private User $a;

    private User $b;

    private TipoVehiculo $pickup;

    private TipoVehiculo $camion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = $this->crearUsuario();
        $this->b = $this->crearUsuario();

        $this->comoActor(function () {
            $this->pickup = TipoVehiculo::create(['nombre' => 'Pickup']);
            $this->camion = TipoVehiculo::create(['nombre' => 'Camión']);
        });
    }

    /** Escribe directamente en los modelos con el usuario A; después hay que volver a autenticar la API. */
    private function comoActor(\Closure $accion): void
    {
        Auth::setUser($this->a);
        $accion();
        Auth::forgetGuards();
    }

    /** @return array<string, mixed> */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'tipo_vehiculo_id' => $this->pickup->id, 'marca' => 'Toyota', 'modelo' => 'Hilux',
            'placa' => 'HAA1234', 'anio' => 2020, 'color' => 'Blanco',
        ], $cambios);
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/vehiculos')->assertStatus(401);
        $this->getJson('/api/vehiculos/catalogos')->assertStatus(401);
        $this->postJson('/api/vehiculos', $this->datos())->assertStatus(401);
        $this->assertSame(0, Vehiculo::withTrashed()->count());
    }

    public function test_crea_con_marca_y_modelo_nuevos_y_auditoria_del_token(): void
    {
        Sanctum::actingAs($this->a);

        $this->postJson('/api/vehiculos', $this->datos(['placa' => ' haa-12 34 ', 'created_by' => $this->b->id]))
            ->assertCreated()
            ->assertJsonPath('data.placa', 'HAA1234')
            ->assertJsonPath('data.tipo.nombre', 'Pickup')
            ->assertJsonPath('data.marca.nombre', 'Toyota')
            ->assertJsonPath('data.modelo.nombre', 'Hilux')
            ->assertJsonPath('data.descripcion', 'Toyota Hilux 2020 · HAA1234')
            ->assertJsonPath('data.created_by', $this->a->id);

        $this->assertSame($this->a->id, MarcaVehiculo::sole()->created_by);
        $this->assertSame($this->a->id, ModeloVehiculo::sole()->created_by);
    }

    public function test_reutiliza_marca_y_modelo_sin_distinguir_mayusculas(): void
    {
        Sanctum::actingAs($this->a);
        $this->postJson('/api/vehiculos', $this->datos())->assertCreated();
        $this->postJson('/api/vehiculos', $this->datos(['placa' => 'HAA0002', 'marca' => ' TOYOTA ', 'modelo' => 'hilux']))
            ->assertCreated()->assertJsonPath('data.modelo.nombre', 'Hilux');
        // El mismo nombre de modelo en otra marca es otro modelo.
        $this->postJson('/api/vehiculos', $this->datos(['placa' => 'HAA0003', 'marca' => 'Otra']))->assertCreated();

        $this->assertSame(2, MarcaVehiculo::count());
        $this->assertSame(2, ModeloVehiculo::count());
    }

    public function test_reactiva_una_marca_que_estaba_en_la_papelera(): void
    {
        $this->comoActor(fn () => MarcaVehiculo::create(['nombre' => 'Toyota'])->delete());

        Sanctum::actingAs($this->a);
        $this->postJson('/api/vehiculos', $this->datos())->assertCreated();

        $this->assertSame(1, MarcaVehiculo::withTrashed()->count());
        $this->assertNull(MarcaVehiculo::sole()->deleted_by);
    }

    public function test_valida_campos_y_tipo_activo(): void
    {
        Sanctum::actingAs($this->a);
        $this->postJson('/api/vehiculos', ['placa' => 'HA#1', 'anio' => 1900, 'tipo_vehiculo_id' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['placa', 'anio', 'tipo_vehiculo_id', 'marca', 'modelo']);

        $this->comoActor(fn () => $this->camion->delete());
        Sanctum::actingAs($this->a);
        $this->postJson('/api/vehiculos', $this->datos(['tipo_vehiculo_id' => $this->camion->id]))
            ->assertJsonValidationErrors('tipo_vehiculo_id');

        // Un intento inválido no deja marcas sueltas.
        $this->assertSame(0, MarcaVehiculo::count());
    }

    public function test_anio_de_cuatro_digitos_hasta_el_proximo_anio(): void
    {
        Sanctum::actingAs($this->a);
        $this->postJson('/api/vehiculos', $this->datos(['placa' => 'HAA7777', 'anio' => 1985]))->assertCreated(); // un carro de segunda
        $this->postJson('/api/vehiculos', $this->datos(['placa' => 'HAA7778', 'anio' => now()->year + 2]))
            ->assertUnprocessable()->assertJsonValidationErrors(['anio' => 'debe estar entre']);
        $this->postJson('/api/vehiculos', $this->datos(['placa' => 'HAA7779', 'anio' => 20180]))
            ->assertUnprocessable()->assertJsonValidationErrors(['anio' => '4 dígitos']);
    }

    public function test_placa_unica_tambien_frente_a_la_papelera(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/vehiculos', $this->datos())->json('data.id');

        $this->postJson('/api/vehiculos', $this->datos(['placa' => 'haa 1234']))->assertJsonValidationErrors('placa');
        // Al editar puede conservar su propia placa.
        $this->putJson("/api/vehiculos/$id", $this->datos(['color' => 'Rojo']))->assertOk();

        $this->deleteJson("/api/vehiculos/$id")->assertNoContent();
        $this->postJson('/api/vehiculos', $this->datos())->assertJsonValidationErrors('placa');
    }

    public function test_listado_busca_filtra_y_pagina(): void
    {
        Sanctum::actingAs($this->a);
        $this->postJson('/api/vehiculos', $this->datos())->assertCreated();
        $this->postJson('/api/vehiculos', $this->datos([
            'tipo_vehiculo_id' => $this->camion->id, 'marca' => 'Isuzu', 'modelo' => 'NPR', 'placa' => 'HBB5678', 'color' => 'Azul',
        ]))->assertCreated();

        foreach (['hbb-5678' => 'HBB5678', 'isuzu azul' => 'HBB5678', 'npr' => 'HBB5678', 'blanco' => 'HAA1234', 'toyota 1234' => 'HAA1234'] as $q => $placa) {
            $this->getJson('/api/vehiculos?q='.urlencode($q))->assertJsonCount(1, 'data')->assertJsonPath('data.0.placa', $placa);
        }
        $this->getJson('/api/vehiculos?q=toyota+azul')->assertJsonCount(0, 'data');

        $isuzu = MarcaVehiculo::where('nombre', 'Isuzu')->firstOrFail();
        $this->getJson("/api/vehiculos?marca_vehiculo_id={$isuzu->id}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.placa', 'HBB5678');
        $this->getJson("/api/vehiculos?tipo_vehiculo_id={$this->pickup->id}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.placa', 'HAA1234');
        $this->getJson("/api/vehiculos?tipo_vehiculo_id={$this->pickup->id}&q=npr")->assertJsonCount(0, 'data');
        $this->getJson('/api/vehiculos?per_page=7')->assertJsonValidationErrors('per_page');

        for ($i = 1; $i <= 9; $i++) {
            $this->postJson('/api/vehiculos', $this->datos(['placa' => "HCC000$i"]))->assertCreated();
        }
        $pagina = $this->getJson('/api/vehiculos?per_page=10&q=h&page=2')->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 11);
        $this->assertStringContainsString('q=h', $pagina->json('links.prev'));
    }

    public function test_catalogos_para_el_formulario(): void
    {
        Sanctum::actingAs($this->a);
        $this->postJson('/api/vehiculos', $this->datos())->assertCreated();

        // Marcas y modelos registrados (cada modelo con su tipo), colores y rango de años.
        $this->getJson('/api/vehiculos/catalogos')->assertOk()
            ->assertJsonPath('data.tipos.0.nombre', 'Pickup')
            ->assertJsonPath('data.marcas.0.nombre', 'Toyota')
            ->assertJsonPath('data.modelos.0.tipo_vehiculo_id', $this->pickup->id)
            ->assertJsonPath('data.colores.0', 'Blanco')
            ->assertJsonPath('data.anio.minimo', 1950);
    }

    public function test_al_editar_solo_cambian_placa_y_color(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/vehiculos', $this->datos())->json('data.id');
        $anio = Vehiculo::find($id)->anio;

        Sanctum::actingAs($this->b);
        // Tipo, marca, modelo y año enviados se ignoran.
        $this->putJson("/api/vehiculos/$id", $this->datos(['modelo' => 'Tacoma', 'marca' => 'Nissan', 'anio' => 1999, 'placa' => 'hbb-5678', 'color' => 'Rojo']))->assertOk()
            ->assertJsonPath('data.modelo.nombre', 'Hilux')
            ->assertJsonPath('data.anio', $anio)
            ->assertJsonPath('data.placa', 'HBB5678')
            ->assertJsonPath('data.color', 'Rojo')
            ->assertJsonPath('data.created_by', $this->a->id)
            ->assertJsonPath('data.updated_by', $this->b->id);

        $this->putJson('/api/vehiculos/999', $this->datos(['placa' => 'HZZ9999']))->assertNotFound();
    }

    public function test_papelera_y_restaurar_exige_catalogos_activos(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/vehiculos', $this->datos())->json('data.id');

        $this->deleteJson("/api/vehiculos/$id")->assertNoContent();
        $this->assertSame($this->a->id, Vehiculo::withTrashed()->find($id)->deleted_by);
        $this->getJson("/api/vehiculos/$id")->assertNotFound();
        $this->getJson('/api/vehiculos')->assertJsonCount(0, 'data');
        $this->getJson('/api/vehiculos?ver=eliminados')->assertJsonCount(1, 'data');

        $marca = MarcaVehiculo::sole();
        $this->comoActor(fn () => $marca->delete());
        Sanctum::actingAs($this->a);
        $this->postJson("/api/vehiculos/$id/restaurar")->assertJsonValidationErrors('vehiculo');

        $this->comoActor(fn () => $marca->restore());
        Sanctum::actingAs($this->b);
        $this->postJson("/api/vehiculos/$id/restaurar")->assertOk()
            ->assertJsonPath('data.deleted_at', null)
            ->assertJsonPath('data.deleted_by', null)
            ->assertJsonPath('data.updated_by', $this->b->id);
    }

    public function test_el_modelo_define_el_tipo_y_el_color_y_anio_salen_de_listas(): void
    {
        Sanctum::actingAs($this->a);
        $this->postJson('/api/vehiculos', $this->datos())->assertCreated()->assertJsonPath('data.tipo.nombre', 'Pickup');

        // Modelo ya registrado: el tipo enviado se ignora y no hace falta enviarlo.
        $this->postJson('/api/vehiculos', $this->datos(['placa' => 'HAA9999', 'tipo_vehiculo_id' => $this->camion->id]))
            ->assertCreated()->assertJsonPath('data.tipo.nombre', 'Pickup');
        $sinTipo = $this->datos(['placa' => 'HAA8888', 'modelo' => 'hilux']);
        unset($sinTipo['tipo_vehiculo_id']);
        $this->postJson('/api/vehiculos', $sinTipo)->assertCreated()->assertJsonPath('data.modelo.nombre', 'Hilux');

        // Modelo nuevo: el tipo es obligatorio.
        $nuevo = $this->datos(['placa' => 'HAA7777', 'modelo' => 'Land Cruiser']);
        unset($nuevo['tipo_vehiculo_id']);
        $this->postJson('/api/vehiculos', $nuevo)->assertUnprocessable()
            ->assertJsonValidationErrors(['tipo_vehiculo_id' => 'El modelo es nuevo']);

        $this->postJson('/api/vehiculos', $this->datos(['placa' => 'HAA6666', 'color' => 'Fucsia', 'anio' => 1949]))
            ->assertUnprocessable()->assertJsonValidationErrors(['color' => 'Elija un color de la lista.', 'anio']);
    }
}
