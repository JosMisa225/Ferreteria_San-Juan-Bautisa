<?php

namespace Tests\Feature\Catalogos;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Ventas\ConDatosDeVenta;
use Tests\TestCase;

/** Panel de métodos de pago (web y API), solo para el administrador. */
class MetodoPagoTest extends TestCase
{
    use ConDatosDeVenta;
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
        $this->prepararVentas($this->usuario);
    }

    public function test_api_registra_y_no_repite(): void
    {
        Sanctum::actingAs($this->usuario);
        $this->postJson('/api/metodos-pago', ['nombre' => ' Depósito   bancario '])->assertCreated()
            ->assertJsonPath('data.nombre', 'Depósito bancario')->assertJsonPath('data.es_efectivo', false)
            ->assertJsonPath('data.pide', 'referencia_pago');
        $this->postJson('/api/metodos-pago', ['nombre' => 'TARJETA'])->assertJsonValidationErrors('nombre');
        $this->postJson('/api/metodos-pago', ['nombre' => '123'])->assertJsonValidationErrors('nombre');
        $this->getJson('/api/metodos-pago')->assertOk()->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.nombre', 'Efectivo')->assertJsonPath('data.0.pide', 'monto_recibido');
    }

    public function test_efectivo_no_se_renombra_ni_se_elimina(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->efectivo->id;
        $this->putJson("/api/metodos-pago/$id", ['nombre' => 'Contado'])->assertJsonValidationErrors('nombre');
        $this->putJson("/api/metodos-pago/$id", ['nombre' => 'Efectivo'])->assertOk();
        $this->deleteJson("/api/metodos-pago/$id")->assertJsonValidationErrors('metodo');
        $this->assertNotSoftDeleted('metodos_pago', ['id' => $id]);
    }

    public function test_en_la_papelera_ya_no_se_cobra_pero_las_ventas_lo_conservan(): void
    {
        Sanctum::actingAs($this->usuario);
        $venta = $this->postJson('/api/ventas', $this->datosVenta(['metodo_pago_id' => $this->tarjeta->id]))->assertCreated()->json('data.id');
        $this->getJson("/api/metodos-pago/{$this->tarjeta->id}")->assertJsonPath('data.ventas', 1);

        $this->deleteJson("/api/metodos-pago/{$this->tarjeta->id}")->assertNoContent();
        $this->getJson("/api/ventas/$venta")->assertJsonPath('data.metodo_pago.nombre', 'Tarjeta');
        $this->postJson('/api/ventas', $this->datosVenta(['metodo_pago_id' => $this->tarjeta->id]))
            ->assertJsonValidationErrors('metodo_pago_id');

        $this->postJson("/api/metodos-pago/{$this->tarjeta->id}/restaurar")->assertOk();
        $this->postJson('/api/ventas', $this->datosVenta(['metodo_pago_id' => $this->tarjeta->id]))->assertCreated();
    }

    public function test_pantallas_y_solo_administrador(): void
    {
        $this->actingAs($this->usuario)->get(route('metodos-pago.index'))->assertOk()->assertSee('Nuevo método');
        $this->get(route('ventas.index'))->assertSee(route('metodos-pago.index'), false);
        $this->get(route('metodos-pago.show', $this->efectivo->id))->assertOk()->assertSee('Con cuánto paga')->assertDontSee('btn-peligro', false);
        $this->get(route('metodos-pago.edit', $this->efectivo->id))->assertOk()->assertSee('no se renombra')->assertSee('readonly', false);
        $this->get(route('metodos-pago.show', $this->tarjeta->id))->assertOk()->assertSee('Número de referencia');
        $this->post(route('metodos-pago.store'), ['nombre' => 'Transferencia'])->assertSessionHasNoErrors();

        foreach ([Rol::CAJERO, Rol::BODEGUERO] as $rol) {
            $otro = $this->crearUsuario(rol: $rol);
            $this->actingAs($otro)->get(route('metodos-pago.index'))->assertForbidden();
            Sanctum::actingAs($otro);
            $this->getJson('/api/metodos-pago')->assertForbidden();
        }
    }
}
