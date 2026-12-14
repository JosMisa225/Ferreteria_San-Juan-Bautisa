<?php

namespace Tests\Feature\Clientes;

use App\Models\Cargo;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Persona;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** Un proveedor o un empleado también puede ser cliente, y un cliente puede contratarse como empleado. */
class ClienteDesdeOtrosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ferreteria.admin' => [
            'usuario' => 'admin', 'email' => 'admin@ferreteria.test', 'password' => 'clave-de-prueba',
            'nombre' => 'Administrador', 'apellido' => 'del Sistema', 'dni' => '0801199900001',
        ]]);
        $this->seed();
        $this->admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();
        $this->actingAs($this->admin);
    }

    private function proveedor(string $rtn): Proveedor
    {
        return Proveedor::where('empresa_id', Empresa::where('rtn', $rtn)->value('id'))->firstOrFail();
    }

    public function test_un_proveedor_se_añade_como_cliente_con_sus_datos(): void
    {
        $proveedor = $this->proveedor('08019015000202'); // Cementos y Agregados: aún no es cliente
        $this->get(route('proveedores.show', $proveedor->id))->assertSee('Añadir como cliente');

        $respuesta = $this->post(route('proveedores.cliente', $proveedor->id));

        $cliente = Cliente::where('empresa_id', $proveedor->empresa_id)->firstOrFail();
        $respuesta->assertRedirect(route('clientes.show', $cliente->id))->assertSessionHas('status', '«Cementos y Agregados de Honduras» ahora también es cliente.');
        $this->assertSame($this->admin->id, $cliente->created_by);
        $this->get(route('clientes.show', $cliente->id))->assertSee('También es proveedor');
        $this->get(route('proveedores.show', $proveedor->id))->assertDontSee('Añadir como cliente')->assertSee('Ver como cliente');

        // Repetirlo no duplica.
        $this->post(route('proveedores.cliente', $proveedor->id))->assertSessionHas('status', '«Cementos y Agregados de Honduras» ya era cliente.');
        $this->assertSame(1, Cliente::withTrashed()->where('empresa_id', $proveedor->empresa_id)->count());
    }

    public function test_si_ya_fue_cliente_se_restaura_de_la_papelera(): void
    {
        $proveedor = $this->proveedor('06019012345602'); // Inversiones Pacífico ya es cliente
        $cliente = Cliente::where('empresa_id', $proveedor->empresa_id)->firstOrFail();
        Auth::setUser($this->admin);
        $cliente->delete();

        $this->post(route('proveedores.cliente', $proveedor->id))
            ->assertRedirect(route('clientes.show', $cliente->id))
            ->assertSessionHas('status', '«Inversiones Pacífico S.A.» ya había sido cliente: se restauró de la papelera.');
        $this->assertFalse($cliente->fresh()->trashed());
    }

    public function test_un_empleado_se_añade_como_cliente(): void
    {
        $empleado = Empleado::whereHas('persona', fn ($q) => $q->where('dni', '0601199100801'))->firstOrFail(); // Laura
        $this->get(route('empleados.show', $empleado->id))->assertSee('Añadir como cliente');

        $this->post(route('empleados.cliente', $empleado->id))->assertSessionHas('status', 'Laura Patricia Espinal Rivera ahora también es cliente.');

        $cliente = Cliente::where('persona_id', $empleado->persona_id)->firstOrFail();
        $this->get(route('clientes.show', $cliente->id))->assertSee('También es empleado')->assertSee('Ver como empleado')->assertDontSee('Contratar como empleado');
        $this->get(route('empleados.show', $empleado->id))->assertSee('También es cliente');
    }

    public function test_un_cliente_se_contrata_como_empleado_con_sus_datos(): void
    {
        $persona = Persona::where('dni', '0601199500101')->firstOrFail(); // cliente natural de prueba
        $cliente = Cliente::where('persona_id', $persona->id)->firstOrFail();

        $this->get(route('clientes.show', $cliente->id))->assertSee('Contratar como empleado');
        $this->get(route('empleados.create', ['cliente' => $cliente->id]))
            ->assertOk()
            ->assertSee('value="0601199500101"', false)
            ->assertSee('name="confirmar_dni" value="0601199500101"', false)
            ->assertSee('ya es cliente: se usarán sus datos registrados');

        $this->post(route('empleados.store'), [
            'dni' => '0601199500101', 'confirmar_dni' => '0601199500101',
            'primer_nombre' => $persona->primer_nombre, 'primer_apellido' => $persona->primer_apellido,
            'fecha_nacimiento' => $persona->fecha_nacimiento?->format('Y-m-d') ?? '1995-01-01',
            'cargo_id' => Cargo::where('nombre', 'Vendedor')->value('id'),
            'fecha_contratacion' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Empleado::where('persona_id', $persona->id)->count());
        $this->assertSame(1, Persona::where('dni', '0601199500101')->count()); // la misma persona
        $this->get(route('clientes.show', $cliente->id))->assertSee('También es empleado');
    }
}
