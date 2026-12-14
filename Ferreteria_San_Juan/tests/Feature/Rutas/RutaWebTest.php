<?php

namespace Tests\Feature\Rutas;

use App\Models\Cargo;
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
        // Conductor y ayudantes en listas desplegables, filtradas por cargo (los ayudantes se agregan como etiquetas).
        $this->actingAs($this->usuario)->get(route('rutas.create'))->assertOk()->assertSee('HAA1111')
            ->assertSee('name="conductor_id"', false)->assertSee('data-lista-chips', false)
            ->assertSee('<option value="'.$this->kevin->id.'" data-texto', false)
            ->assertDontSee('<option value="'.$this->rosa->id.'" data-texto', false)
            ->assertDontSee('type="checkbox"', false);

        // Una fila vacía se ignora.
        $datos = $this->datos();
        $datos['ayudantes'][] = '';
        $this->post(route('rutas.store'), $datos)->assertSessionHasNoErrors();
        $ruta = Ruta::sole();
        $this->assertSame(2, $ruta->personal()->count());

        $this->get(route('rutas.show', $ruta->id))->assertOk()->assertSee('Iniciar ruta')->assertSee('RUT-000001');
        // Al editar, lo suyo sigue en las listas; en otra ruta nueva del mismo día solo aparece lo libre.
        $this->get(route('rutas.edit', $ruta->id))->assertOk()->assertSee('Zona norte')->assertDontSee('ocupado en')
            ->assertSee('<option value="'.$this->camion->id.'" selected', false)
            ->assertSee('<option value="'.$this->rosa->id.'" selected', false)
            ->assertSee('<option value="'.$this->kevin->id.'" data-texto', false);
        $this->get(route('rutas.create'))->assertOk()->assertDontSee('ocupado en')
            ->assertDontSee('<option value="'.$this->camion->id.'"', false)->assertSee('<option value="'.$this->pickup->id.'"', false)
            ->assertDontSee('<option value="'.$this->rosa->id.'"', false)->assertSee('<option value="'.$this->marvin->id.'"', false)
            ->assertDontSee('<option value="'.$this->kevin->id.'" data-texto', false)->assertSee('<option value="'.$this->elvin->id.'" data-texto', false);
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
        $this->post(route('pedidos.no-recibido', $pedido->id), ['volver' => 'ruta'])
            ->assertRedirect(route('rutas.show', $ruta->id));
        $this->actingAs($this->usuario)->get(route('rutas.show', $ruta->id))->assertSee('Finalizada')->assertDontSee('Finalizar ruta')
            ->assertSee('Vehículo')->assertSee('HAA1111')->assertSee('Ver vehículo');

        $this->get(route('rutas.index', ['q' => 'este']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Finalizada')->assertDontSee('<html', false);
        $this->get(route('rutas.index', ['q' => 'zzz']))->assertSee('No se encontraron rutas');
    }

    public function test_personal_del_dia_y_sin_personal_libre_no_se_programa(): void
    {
        $this->actingAs($this->usuario)->get(route('rutas.index'))->assertOk()
            ->assertSee('Conductores')->assertSee('2 de 2 disponibles')->assertSee('href="'.route('rutas.create').'"', false);

        // Rosa sale con Kevin y Elvin: Marvin queda libre, pero solo, sin repartidor.
        $this->post(route('rutas.store'), $this->datos(['ayudantes' => [$this->kevin->id, $this->elvin->id]]));
        $this->get(route('rutas.index'))->assertSee('No hay ayudantes disponibles')->assertSee('En RUT-000001')
            ->assertSee('1 de 2 disponibles')->assertSee('0 de 2 disponibles')
            ->assertDontSee('href="'.route('rutas.create').'"', false);
        $this->get(route('rutas.create'))->assertRedirect(route('rutas.index'))->assertSessionHasErrors(['ruta' => 'No hay ayudantes disponibles: el conductor no puede salir solo.']);

        // Con Marvin también ocupado, falta conductor.
        $this->post(route('rutas.update', Ruta::sole()->id), ['_method' => 'PUT'] + $this->datos(['ayudantes' => [$this->kevin->id]]));
        $this->post(route('rutas.store'), $this->datos(['vehiculo_id' => $this->pickup->id, 'conductor_id' => $this->marvin->id, 'ayudantes' => [$this->elvin->id]]));
        $this->get(route('rutas.index'))->assertSee('No hay conductores disponibles');

        // Al cancelar una, su personal vuelve a estar libre.
        $this->post(route('rutas.cancelar', Ruta::where('codigo', 'RUT-000002')->value('id')));
        $this->get(route('rutas.create'))->assertOk();
    }

    public function test_errores_cancelar_eliminar_y_restaurar(): void
    {
        $this->actingAs($this->usuario)->from(route('rutas.create'))->post(route('rutas.store'), [])
            ->assertSessionHasErrors(['vehiculo_id' => 'El campo vehículo es obligatorio.', 'fecha', 'conductor_id', 'ayudantes']);

        $this->post(route('rutas.store'), $this->datos());
        $ruta = Ruta::sole();
        $this->post(route('rutas.cancelar', $ruta->id))->assertSessionHasNoErrors();
        $this->delete(route('rutas.destroy', $ruta->id))->assertRedirect(route('rutas.index'));
        $this->get(route('rutas.index', ['ver' => 'eliminados']))->assertSee('Restaurar');
        $this->post(route('rutas.restore', $ruta->id))->assertRedirect(route('rutas.show', $ruta->id));
        $this->assertTrue($ruta->fresh()->tieneEstado(Ruta::CANCELADA));
    }

    public function test_solo_ayudantes_salen_con_el_conductor_y_pedidos_vacio_se_acepta(): void
    {
        $bodeguero = $this->crearUsuario()->empleado;
        $this->comoActor(fn () => $bodeguero->update(['cargo_id' => Cargo::firstOrCreate(['nombre' => 'Bodeguero'])->id]));

        $this->actingAs($this->usuario)->get(route('rutas.create'))->assertOk()
            ->assertSee('Agregar ayudante')->assertSee('<option value="'.$this->kevin->id.'" data-texto', false)
            ->assertDontSee('<option value="'.$bodeguero->id.'" data-texto', false)->assertSee('Agregar pedido');
        $this->post(route('rutas.store'), $this->datos(['ayudantes' => [$this->kevin->id, $bodeguero->id]]))
            ->assertSessionHasErrors('ayudantes.1');

        // Sin pedidos (solo el campo oculto vacío) también se guarda: se agregan después.
        $this->post(route('rutas.store'), $this->datos(['pedidos' => '']))->assertSessionHasNoErrors();
        $this->assertSame(0, Ruta::sole()->entregas()->count());
    }
}
