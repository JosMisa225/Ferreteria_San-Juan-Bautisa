<?php

namespace Tests\Feature\Catalogos;

use App\Models\Rol;
use App\Models\UnidadMedida;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Cotizaciones\ConDatosDeCotizacion;
use Tests\TestCase;

/** Panel de unidades de medida (web y API), solo para el administrador. */
class UnidadMedidaTest extends TestCase
{
    use ConDatosDeCotizacion;
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
        $this->prepararDatos($this->usuario);
    }

    public function test_api_registra_normaliza_y_no_repite(): void
    {
        Sanctum::actingAs($this->usuario);
        $this->postJson('/api/unidades', ['nombre' => '  Metro   cúbico ', 'abreviatura' => 'm³'])->assertCreated()
            ->assertJsonPath('data.nombre', 'Metro cúbico')->assertJsonPath('data.abreviatura', 'm³')
            ->assertJsonPath('data.productos', 0)->assertJsonPath('data.created_by', $this->usuario->id);

        $this->postJson('/api/unidades', ['nombre' => 'metro CÚBICO', 'abreviatura' => 'mc'])->assertJsonValidationErrors('nombre');
        $this->postJson('/api/unidades', ['nombre' => 'Galón', 'abreviatura' => 'M³'])->assertJsonValidationErrors('abreviatura');
        $this->postJson('/api/unidades', ['nombre' => '12', 'abreviatura' => 'g al'])->assertJsonValidationErrors(['nombre', 'abreviatura']);
        $this->postJson('/api/unidades', [])->assertJsonValidationErrors(['nombre', 'abreviatura']);

        $this->getJson('/api/unidades?q=m³')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_no_elimina_la_unidad_de_un_producto_y_restaura(): void
    {
        Sanctum::actingAs($this->usuario);
        $enUso = $this->martillo->unidad_medida_id;
        $this->deleteJson("/api/unidades/$enUso")->assertJsonValidationErrors('unidad');
        $this->getJson("/api/unidades/$enUso")->assertJsonPath('data.productos', 2);

        $id = $this->postJson('/api/unidades', ['nombre' => 'Rollo', 'abreviatura' => 'rollo'])->json('data.id');
        $this->putJson("/api/unidades/$id", ['nombre' => 'Rollo', 'abreviatura' => 'rll'])->assertOk()->assertJsonPath('data.abreviatura', 'rll');
        $this->deleteJson("/api/unidades/$id")->assertNoContent();
        $this->assertSoftDeleted('unidades_medida', ['id' => $id, 'deleted_by' => $this->usuario->id]);

        $this->postJson('/api/unidades', ['nombre' => 'rollo', 'abreviatura' => 'r'])->assertJsonValidationErrors(['nombre' => 'papelera']);
        $this->getJson('/api/unidades?ver=eliminados')->assertJsonPath('meta.total', 1);
        $this->postJson("/api/unidades/$id/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null);
    }

    public function test_pantallas_y_solo_administrador(): void
    {
        $unidad = UnidadMedida::findOrFail($this->martillo->unidad_medida_id);
        $this->actingAs($this->usuario)->get(route('unidades.index'))->assertOk()->assertSee('Nueva unidad');
        $this->get(route('productos.index'))->assertSee(route('unidades.index'), false);
        $this->get(route('unidades.show', $unidad->id))->assertOk()->assertSee($this->martillo->nombre);
        $this->get(route('unidades.edit', $unidad->id))->assertOk();
        $this->delete(route('unidades.destroy', $unidad->id))->assertSessionHasErrors('unidad');
        $this->post(route('unidades.store'), ['nombre' => 'Galón', 'abreviatura' => 'gal'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('unidades_medida', ['nombre' => 'Galón', 'created_by' => $this->usuario->id]);

        foreach ([Rol::CAJERO, Rol::BODEGUERO, Rol::REPARTIDOR] as $rol) {
            $otro = $this->crearUsuario(rol: $rol);
            $this->actingAs($otro)->get(route('unidades.index'))->assertForbidden();
            $this->get(route('productos.index'))->assertDontSee(route('unidades.index'), false);
            Sanctum::actingAs($otro);
            $this->postJson('/api/unidades', ['nombre' => 'Caja', 'abreviatura' => 'cja'])->assertForbidden();
        }
    }
}
