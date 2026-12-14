<?php

namespace Tests\Feature\Vehiculos;

use App\Models\TipoVehiculo;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class VehiculoWebTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    private TipoVehiculo $pickup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
        Auth::setUser($this->usuario);
        $this->pickup = TipoVehiculo::create(['nombre' => 'Pickup']);
        Auth::forgetGuards();
    }

    /** @return array<string, mixed> */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'tipo_vehiculo_id' => $this->pickup->id, 'marca' => 'Toyota', 'modelo' => 'Hilux', 'placa' => 'HAA1234', 'anio' => '', 'color' => '',
        ], $cambios);
    }

    public function test_invitado_va_al_login(): void
    {
        $this->get('/vehiculos')->assertRedirect(route('login'));
        $this->post('/vehiculos', $this->datos())->assertRedirect(route('login'));
    }

    public function test_registra_y_muestra_el_detalle(): void
    {
        $this->actingAs($this->usuario)->get(route('vehiculos.create'))->assertOk()->assertSee('Nuevo vehículo')->assertSee('Pickup');

        $this->post(route('vehiculos.store'), $this->datos(['placa' => 'x']))->assertSessionHasErrors('placa');
        $this->post(route('vehiculos.store'), $this->datos())
            ->assertRedirect(route('vehiculos.show', Vehiculo::sole()->id));

        $this->get(route('vehiculos.show', Vehiculo::sole()->id))->assertOk()->assertSee('Vehículo HAA1234 ·')->assertSee('Toyota');
        $this->get(route('vehiculos.create'))->assertSee('<option value="Toyota">', false);
    }

    public function test_listado_ajax_edicion_y_papelera(): void
    {
        $this->actingAs($this->usuario)->post(route('vehiculos.store'), $this->datos());
        $vehiculo = Vehiculo::sole();

        $this->get(route('vehiculos.index'))->assertOk()->assertSee('HAA1234')->assertSee('data-list-form', false);
        $this->get(route('vehiculos.index', ['q' => 'hilux']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('HAA1234')->assertDontSee('<html', false);
        $this->get(route('vehiculos.index', ['q' => 'zzz']))->assertSee('No se encontraron vehículos');

        $this->get(route('vehiculos.edit', $vehiculo->id))->assertOk()->assertSee('Hilux')->assertDontSee('name="modelo"', false)->assertDontSee('name="anio"', false);
        $this->put(route('vehiculos.update', $vehiculo->id), $this->datos(['color' => 'Verde']))
            ->assertRedirect(route('vehiculos.show', $vehiculo->id));
        $this->assertSame('Verde', $vehiculo->fresh()->color);

        $this->delete(route('vehiculos.destroy', $vehiculo->id))->assertRedirect(route('vehiculos.index'));
        $this->get(route('vehiculos.index', ['ver' => 'eliminados']))->assertSee('Restaurar');
        $this->post(route('vehiculos.restore', $vehiculo->id))->assertRedirect(route('vehiculos.show', $vehiculo->id));
        $this->assertNull($vehiculo->fresh()->deleted_at);
    }
}
