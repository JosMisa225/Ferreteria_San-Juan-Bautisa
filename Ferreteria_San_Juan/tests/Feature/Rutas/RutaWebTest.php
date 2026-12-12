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
        $this->actingAs($this->usuario)->get(route('rutas.create'))->assertOk()->assertSee('HAA1111');

        // Las filas de reserva llegan con rol pero sin empleado: se ignoran.
        $datos = $this->datos();
        $datos['personal'][] = ['empleado_id' => '', 'rol_ruta_id' => $this->ayudante->id];
        $this->post(route('rutas.store'), $datos)->assertSessionHasNoErrors();
        $ruta = Ruta::sole();
        $this->assertSame(2, $ruta->personal()->count());

        $this->get(route('rutas.show', $ruta->id))->assertOk()->assertSee('Iniciar ruta')->assertSee('RUT-000001');
        $this->get(route('rutas.edit', $ruta->id))->assertOk()->assertSee('Zona norte');
        $this->put(route('rutas.update', $ruta->id), $this->datos(['observacion' => 'Zona este']))
            ->assertRedirect(route('rutas.show', $ruta->id));

        $this->post(route('rutas.iniciar', $ruta->id))->assertRedirect(route('rutas.show', $ruta->id));
        $this->get(route('rutas.edit', $ruta->id))->assertRedirect(route('rutas.show', $ruta->id));
        $this->get(route('rutas.show', $ruta->id))->assertSee('Finalizar ruta')->assertDontSee('Cancelar ruta')->assertSee('20:00');
        $this->post(route('rutas.finalizar', $ruta->id))->assertSessionHasNoErrors();

        $this->get(route('rutas.index', ['q' => 'este']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Finalizada')->assertDontSee('<html', false);
        $this->get(route('rutas.index', ['q' => 'zzz']))->assertSee('No se encontraron rutas');
    }

    public function test_errores_cancelar_eliminar_y_restaurar(): void
    {
        $this->actingAs($this->usuario)->from(route('rutas.create'))->post(route('rutas.store'), [])
            ->assertSessionHasErrors(['vehiculo_id' => 'El campo vehículo es obligatorio.', 'fecha', 'personal' => 'Asigne al menos un conductor.']);

        $this->post(route('rutas.store'), $this->datos());
        $ruta = Ruta::sole();
        $this->post(route('rutas.cancelar', $ruta->id))->assertSessionHasNoErrors();
        $this->delete(route('rutas.destroy', $ruta->id))->assertRedirect(route('rutas.index'));
        $this->get(route('rutas.index', ['ver' => 'eliminados']))->assertSee('Restaurar');
        $this->post(route('rutas.restore', $ruta->id))->assertRedirect(route('rutas.show', $ruta->id));
        $this->assertTrue($ruta->fresh()->tieneEstado(Ruta::CANCELADA));
    }
}
