<?php

namespace Tests\Feature\Direcciones;

use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class DireccionWebTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    private Cliente $ana;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
        Auth::setUser($this->usuario);
        $this->ana = Cliente::create(['persona_id' => Persona::create(['dni' => '0601199912345', 'primer_nombre' => 'Ana', 'primer_apellido' => 'López', 'fecha_nacimiento' => '1990-01-01'])->id]);
        Auth::forgetGuards();
    }

    public function test_invitado_va_al_login(): void
    {
        $this->get('/direcciones/create')->assertRedirect(route('login'));
    }

    public function test_agrega_desde_el_cliente_y_vuelve_a_su_detalle(): void
    {
        $this->actingAs($this->usuario)
            ->get(route('direcciones.create', ['cliente_id' => $this->ana->id]))
            ->assertOk()->assertSee('Nueva dirección de entrega');

        $this->post(route('direcciones.store'), [
            'cliente_id' => $this->ana->id, 'direccion' => 'Barrio El Centro', 'ciudad' => 'Choluteca',
        ])->assertRedirect(route('clientes.show', $this->ana->id));

        $this->get(route('clientes.show', $this->ana->id))->assertSee('Barrio El Centro')->assertSee('Agregar dirección');
    }

    public function test_no_hay_listado_propio_y_la_papelera_se_ve_en_el_cliente(): void
    {
        $this->actingAs($this->usuario)->post(route('direcciones.store'), [
            'cliente_id' => $this->ana->id, 'direccion' => 'Colonia Las Palmas', 'ciudad' => 'Choluteca',
        ]);
        $direccion = DireccionCliente::firstOrFail();

        $this->get('/direcciones')->assertStatus(405);
        $this->get('/direcciones/'.$direccion->id)->assertStatus(405);

        $this->get(route('direcciones.edit', $direccion->id))->assertOk();
        $this->put(route('direcciones.update', $direccion->id), ['direccion' => 'x', 'ciudad' => 'Choluteca'])
            ->assertSessionHasErrors('direccion');

        $this->delete(route('direcciones.destroy', $direccion->id))
            ->assertRedirect(route('clientes.show', $this->ana->id));
        $this->get(route('clientes.show', $this->ana->id))->assertSee('Direcciones en la papelera (1)')->assertSee('Restaurar');
        $this->post(route('direcciones.restore', $direccion->id))->assertRedirect(route('clientes.show', $this->ana->id));
        $this->assertNull($direccion->fresh()->deleted_at);
    }
}
