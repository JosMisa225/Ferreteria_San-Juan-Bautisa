<?php

namespace Tests\Feature\Pedidos;

use App\Models\Cargo;
use App\Models\Pedido;
use App\Models\Rol;
use App\Services\DireccionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Una ruta lleva pedidos de una sola ciudad, y bodega marca cada entrega desde
 * la ruta con lo que reportan los ayudantes (ellos no tienen cuenta).
 */
class RutaEntregasTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->prepararPedidos();
    }

    private function pedido(array $cambios = []): Pedido
    {
        $this->actingAs($this->usuario)->post(route('pedidos.store'), $this->datos($cambios))->assertSessionHasNoErrors();

        return Pedido::latest('id')->firstOrFail();
    }

    public function test_una_ruta_lleva_pedidos_de_una_sola_ciudad(): void
    {
        $ruta = $this->crearRuta();
        $choluteca = $this->pedido();
        $sanLorenzo = $this->pedido(['cliente_id' => $this->otroCliente->id, 'direccion_cliente_id' => $this->otraCasa->id]);
        // Misma ciudad escrita distinto: cuenta como la misma.
        $otraDireccion = $this->comoActor($this->usuario, fn () => app(DireccionService::class)
            ->crear(['cliente_id' => $this->cliente->id, 'direccion' => 'Colonia Las Palmas', 'ciudad' => ' CHOLUTECA ']));
        $tambienCholuteca = $this->pedido(['direccion_cliente_id' => $otraDireccion->id]);

        // En la ruta se ofrecen los tres, cada uno con su ciudad (la lista deja elegir solo una).
        $this->actingAs($this->usuario)->get(route('rutas.edit', $ruta->id))->assertOk()
            ->assertSee('data-grupo="choluteca"', false)->assertSee('data-grupo="san lorenzo"', false);

        $this->agregarARuta($choluteca->id, $ruta->id);
        $this->assertThrows(fn () => $this->agregarARuta($sanLorenzo->id, $ruta->id), ValidationException::class,
            "El pedido {$sanLorenzo->codigo} es para San Lorenzo y la ruta va a Choluteca.");
        $this->agregarARuta($tambienCholuteca->id, $ruta->id);
        $this->assertSame(2, $ruta->entregas()->count());

        // Tampoco se puede mover a otra ciudad un pedido que ya va en la ruta.
        $lejos = $this->comoActor($this->usuario, fn () => app(DireccionService::class)
            ->crear(['cliente_id' => $this->cliente->id, 'direccion' => 'Barrio Abajo', 'ciudad' => 'San Lorenzo']));
        $this->actingAs($this->usuario)->put(route('pedidos.update', $choluteca->id), $this->datos(['direccion_cliente_id' => $lejos->id]))
            ->assertSessionHasErrors('direccion_cliente_id');
    }

    public function test_bodega_marca_las_entregas_desde_la_ruta(): void
    {
        $ruta = $this->crearRuta();
        $pedido = $this->pedido();
        $this->agregarARuta($pedido->id, $ruta->id);
        $this->actingAs($this->usuario);
        $this->post(route('pedidos.preparar', $pedido->id));
        $this->post(route('rutas.iniciar', $ruta->id))->assertSessionHasNoErrors();

        $verRuta = route('rutas.show', $ruta->id);
        $this->actingAs($this->bodega())->get(route('rutas.index'))->assertOk()->assertDontSee('Mis rutas');
        $this->get($verRuta)->assertOk()->assertSee($pedido->codigo)->assertSee('Entregado')->assertSee('Marcar no recibido')->assertSee('value="ruta"', false);
        $this->post(route('pedidos.entregar', $pedido->id), ['volver' => 'ruta'])->assertRedirect($verRuta);
        $this->get($verRuta)->assertOk()->assertSee('Finalizada')->assertDontSee('Finalizar ruta');
    }

    public function test_una_cuenta_antigua_de_repartidor_ya_no_entra(): void
    {
        $antigua = $this->crearUsuario(['password' => 'clave-antigua1'], rol: 'Repartidor'); // rol de las cuentas antiguas
        $this->post(route('login'), ['email' => $antigua->email, 'password' => 'clave-antigua1'])->assertSessionHasErrors();
        $this->assertGuest();
        $this->actingAs($antigua)->get(route('dashboard'))->assertRedirect(route('login'));

        // Su empleado (ahora repartidor sin cuenta) se sigue editando sin pedir datos de cuenta.
        $empleado = $antigua->empleado;
        $this->comoActor($this->usuario, fn () => $empleado->update(['cargo_id' => Cargo::firstOrCreate(['nombre' => 'Ayudante'])->id]));
        $this->actingAs($this->usuario)->get(route('empleados.edit', $empleado->id))->assertOk()->assertDontSee('Nueva contraseña');
        $this->put(route('empleados.update', $empleado->id), [
            'dni' => $empleado->persona->dni, 'primer_nombre' => 'Kevin', 'primer_apellido' => 'Amador',
            'fecha_nacimiento' => '2001-01-01', 'cargo_id' => $empleado->cargo_id,
        ])->assertSessionHasNoErrors();
        $this->get(route('empleados.show', $empleado->id))->assertSee('Sin acceso');

        // Si pasa a un cargo con acceso (Bodeguero), su misma cuenta vuelve a entrar con ese rol.
        $bodeguero = $this->comoActor($this->usuario, fn () => Cargo::firstOrCreate(['nombre' => 'Bodeguero']));
        $this->comoActor($this->usuario, fn () => Rol::firstOrCreate(['nombre' => 'Bodeguero']));
        $this->actingAs($this->usuario)->put(route('empleados.update', $empleado->id), [
            'dni' => $empleado->persona->dni, 'primer_nombre' => 'Kevin', 'primer_apellido' => 'Amador',
            'fecha_nacimiento' => '2001-01-01', 'cargo_id' => $bodeguero->id,
            'usuario' => $antigua->name, 'email' => $antigua->email,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Bodeguero', $antigua->fresh()->rol->nombre);
        $this->assertTrue($antigua->fresh()->tieneAcceso());
        $this->post(route('logout'));
        $this->post(route('login'), ['email' => $antigua->email, 'password' => 'clave-antigua1']);
        $this->assertAuthenticatedAs($antigua->fresh());
    }
}
