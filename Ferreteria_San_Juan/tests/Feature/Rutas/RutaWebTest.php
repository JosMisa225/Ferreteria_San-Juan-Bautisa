<?php

namespace Tests\Feature\Rutas;

use App\Models\Ruta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RutaWebTest extends TestCase
{
    use ConRutas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararRutas();
    }

    public function test_invitado_va_al_login(): void
    {
        $this->get(route('rutas.index'))->assertRedirect(route('login'));
    }

    public function test_ciclo_completo_en_pantalla(): void
    {
        // Conductor y repartidores en cajas separadas, filtrados por cargo.
        $this->actingAs($this->usuario)->get(route('rutas.create'))->assertOk()->assertSee('HAA1111')
            ->assertSee('name="conductor_id"', false)->assertSee('name="repartidores[]" value="'.$this->kevin->id.'"', false)
            ->assertDontSee('name="repartidores[]" value="'.$this->rosa->id.'"', false);

        // Una casilla vacía se ignora.
        $datos = $this->datos();
        $datos['repartidores'][] = '';
        $this->post(route('rutas.store'), $datos)->assertSessionHasNoErrors();
        $ruta = Ruta::sole();
        $this->assertSame(2, $ruta->personal()->count());

        $this->get(route('rutas.show', $ruta->id))->assertOk()->assertSee('Iniciar ruta')->assertSee('RUT-000001');
        // Al editar, su propia ruta no la marca como ocupada; en otra nueva del mismo día sí.
        $this->get(route('rutas.edit', $ruta->id))->assertOk()->assertSee('Zona norte')->assertDontSee('ocupado en');
        $this->get(route('rutas.create'))->assertSee('ocupado en RUT-000001');
        $this->getJson(route('rutas.disponibilidad', ['fecha' => today()->addDay()->toDateString()]))->assertOk()
            ->assertJsonPath('data.vehiculos.0.ocupado', null);
        $this->put(route('rutas.update', $ruta->id), $this->datos(['observacion' => 'Zona este']))
            ->assertRedirect(route('rutas.show', $ruta->id));

        $this->get(route('rutas.show', $ruta->id))->assertSee('Asígnele pedidos');
        $pedido = $this->conPedido($ruta->id);
        $this->post(route('rutas.iniciar', $ruta->id))->assertRedirect(route('rutas.show', $ruta->id));
        $this->get(route('rutas.edit', $ruta->id))->assertRedirect(route('rutas.show', $ruta->id));
        $this->get(route('rutas.show', $ruta->id))->assertDontSee('Finalizar ruta')->assertDontSee('Cancelar ruta')->assertSee('20:00')
            ->assertSee('0 de 1 entregas')->assertSee('Marcar no recibido');
        $this->post(route('pedidos.no-recibido', $pedido->id), ['volver' => 'ruta'])->assertRedirect(route('rutas.show', $ruta->id));
        $this->get(route('rutas.show', $ruta->id))->assertSee('De regreso')->assertSee('Finalizar ruta');
        $this->post(route('rutas.finalizar', $ruta->id))->assertSessionHasNoErrors();

        $this->get(route('rutas.index', ['q' => 'este']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Finalizada')->assertDontSee('<html', false);
        $this->get(route('rutas.index', ['q' => 'zzz']))->assertSee('No se encontraron rutas');
    }

    public function test_errores_cancelar_eliminar_y_restaurar(): void
    {
        $this->actingAs($this->usuario)->from(route('rutas.create'))->post(route('rutas.store'), [])
            ->assertSessionHasErrors(['vehiculo_id' => 'El campo vehículo es obligatorio.', 'fecha'])
            ->assertSessionDoesntHaveErrors('conductor_id'); // el conductor se puede asignar después

        $this->post(route('rutas.store'), $this->datos());
        $ruta = Ruta::sole();
        $this->post(route('rutas.cancelar', $ruta->id))->assertSessionHasNoErrors();
        $this->delete(route('rutas.destroy', $ruta->id))->assertRedirect(route('rutas.index'));
        $this->get(route('rutas.index', ['ver' => 'eliminados']))->assertSee('Restaurar');
        $this->post(route('rutas.restore', $ruta->id))->assertRedirect(route('rutas.show', $ruta->id));
        $this->assertTrue($ruta->fresh()->tieneEstado(Ruta::CANCELADA));
    }
}
