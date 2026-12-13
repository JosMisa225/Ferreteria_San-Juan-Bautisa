<?php

namespace Tests\Feature\Clientes;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClienteWebTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->usuario = $this->crearUsuario();
    }

    private function crearNatural(string $dni, string $nombre): Cliente
    {
        $this->actingAs($this->usuario)->post('/clientes', [
            'tipo' => 'natural', 'dni' => $dni, 'primer_nombre' => $nombre, 'primer_apellido' => 'Prueba', 'fecha_nacimiento' => '1990-01-01', 'telefonos' => ['9999-1111'],
        ])->assertRedirect();

        return Cliente::latest('id')->firstOrFail();
    }

    public function test_listado_alterna_entre_activos_y_eliminados(): void
    {
        $this->actingAs($this->usuario)->get('/clientes')->assertOk()->assertSee('Ver eliminados')
            ->assertDontSee('Por página')->assertDontSee('name="ver"', false);
        $this->get('/clientes?ver=eliminados&q=ana')->assertOk()->assertSee('Volver a los activos')
            ->assertSee('name="ver" value="eliminados"', false)->assertSee('/clientes?q=ana"', false);
    }

    public function test_requiere_sesion(): void
    {
        $this->get('/clientes')->assertRedirect(route('login'));
        $this->post('/clientes', ['tipo' => 'natural'])->assertRedirect(route('login'));
    }

    public function test_formulario_muestra_solo_la_seccion_del_tipo(): void
    {
        $this->actingAs($this->usuario)->get('/clientes/create')
            ->assertOk()->assertSee('Datos de la persona')->assertDontSee('Datos de la empresa');
        $this->actingAs($this->usuario)->get('/clientes/create?tipo=juridico')
            ->assertOk()->assertSee('Datos de la empresa')->assertSee('name="razon_social"', false);
    }

    public function test_errores_por_campo_vuelven_al_formulario_del_tipo(): void
    {
        $this->actingAs($this->usuario)->from('/clientes/create?tipo=juridico')
            ->post('/clientes', ['tipo' => 'juridico'])
            ->assertRedirect('/clientes/create?tipo=juridico')
            ->assertSessionHasErrors(['razon_social', 'rtn']);
    }

    public function test_listado_completo_parcial_ajax_y_filtro(): void
    {
        $this->crearNatural('0801199900001', 'Carlos');
        $this->actingAs($this->usuario)->post('/clientes', [
            'tipo' => 'juridico', 'razon_social' => 'Ferretería Aliada', 'rtn' => '08019000000001', 'telefonos' => ['2782-0000'],
        ]);

        $this->actingAs($this->usuario)->get('/clientes')
            ->assertOk()->assertSee('data-list-form', false)->assertSee('Carlos Prueba')->assertSee('Ferretería Aliada');

        $parcial = $this->actingAs($this->usuario)
            ->get('/clientes?tipo=juridico', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Ferretería Aliada')->assertDontSee('Carlos Prueba');
        $this->assertStringNotContainsString('<html', $parcial->getContent());

        $this->actingAs($this->usuario)
            ->get('/clientes?q=0801199900001', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertSee('Carlos Prueba')->assertDontSee('Ferretería Aliada');
    }

    public function test_ver_editar_eliminar_y_restaurar(): void
    {
        $cliente = $this->crearNatural('0801199900002', 'Lucía');

        $this->actingAs($this->usuario)->get("/clientes/{$cliente->id}")
            ->assertOk()->assertSee('Lucía Prueba')->assertSee('Sin direcciones registradas.');
        $this->actingAs($this->usuario)->get("/clientes/{$cliente->id}/edit")
            ->assertOk()->assertSee('0801199900002')->assertSee('Añadir teléfono');

        $this->actingAs($this->usuario)->put("/clientes/{$cliente->id}", [
            'dni' => '0801199900002', 'primer_nombre' => 'Lucía', 'primer_apellido' => 'Mejía', 'fecha_nacimiento' => '1990-01-01', 'telefonos' => ['9999-1111'],
        ])->assertRedirect(route('clientes.show', $cliente->id));
        $this->assertSame('Mejía', $cliente->persona()->value('primer_apellido'));

        $this->actingAs($this->usuario)->delete("/clientes/{$cliente->id}")->assertRedirect(route('clientes.index'));
        $this->assertSoftDeleted($cliente);
        $this->actingAs($this->usuario)->get('/clientes?ver=eliminados')->assertSee('Restaurar');

        $this->actingAs($this->usuario)->post("/clientes/{$cliente->id}/restaurar")->assertRedirect();
        $this->assertNotSoftDeleted($cliente);
    }

    public function test_dialogo_crea_el_cliente_y_responde_json(): void
    {
        $this->actingAs($this->usuario)->postJson('/clientes', [
            'tipo' => 'natural', 'dni' => '0801199912345', 'primer_nombre' => 'Ana', 'primer_apellido' => 'López', 'fecha_nacimiento' => '1990-01-01',
        ])->assertUnprocessable()->assertJsonValidationErrors('telefonos');

        $this->postJson('/clientes', [
            'tipo' => 'natural', 'dni' => '0801199912345', 'primer_nombre' => 'Ana', 'primer_apellido' => 'López', 'fecha_nacimiento' => '1990-01-01', 'telefonos' => ['9999 1111'],
        ])->assertCreated()->assertJsonPath('data.nombre', 'Ana López')->assertJsonPath('data.documento', '0801199912345');
    }

    public function test_dni_de_un_empleado_pide_confirmacion_en_el_formulario(): void
    {
        $dni = $this->usuario->empleado->persona->dni;
        $datos = ['tipo' => 'natural', 'dni' => $dni, 'primer_nombre' => 'Otro', 'primer_apellido' => 'Nombre', 'fecha_nacimiento' => '1990-01-01', 'telefonos' => ['9999-1111']];

        $this->actingAs($this->usuario)->from('/clientes/create')->post('/clientes', $datos)
            ->assertRedirect('/clientes/create');
        $this->get('/clientes/create')->assertSee('Este DNI ya es de')->assertSee('Sí, es la misma persona')->assertSee('name="confirmar_dni" value="'.$dni.'"', false);

        $this->post('/clientes', $datos + ['confirmar_dni' => $dni])->assertSessionHasNoErrors();
        $this->assertSame(1, Cliente::count());
    }
}
