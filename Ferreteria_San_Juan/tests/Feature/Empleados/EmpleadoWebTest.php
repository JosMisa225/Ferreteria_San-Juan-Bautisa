<?php

namespace Tests\Feature\Empleados;

use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class EmpleadoWebTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Cargo $cargo;

    private Rol $rol;

    private Cargo $vendedor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = $this->administrador();
        try {
            Auth::setUser($this->admin);
            $this->cargo = Cargo::firstOrCreate(['nombre' => 'Bodeguero']);
            $this->rol = Rol::firstOrCreate(['nombre' => 'Bodeguero']);
            $this->vendedor = Cargo::firstOrCreate(['nombre' => 'Vendedor']); // sin acceso al sistema
        } finally {
            Auth::forgetGuards();
        }
    }

    /** @return array<string, mixed> */
    private function formulario(array $cambios = []): array
    {
        return array_merge([
            'dni' => '0601199900111', 'primer_nombre' => 'Pedro', 'primer_apellido' => 'Gómez', 'fecha_nacimiento' => '1990-01-01', 'sexo' => '', 'correo' => '',
            'cargo_id' => $this->cargo->id, 'fecha_contratacion' => '2026-01-15',
            'usuario' => 'pgomez', 'email' => 'pgomez@ferreteria.test', 'password' => 'Bodega2026', 'password_confirmation' => 'Bodega2026',
        ], $cambios);
    }

    public function test_requiere_sesion_y_rol_administrador(): void
    {
        $this->get('/empleados')->assertRedirect(route('login'));

        $cajero = $this->crearUsuario(rol: 'Cajero');
        $this->actingAs($cajero)->get('/empleados')->assertForbidden();
        $this->get('/')->assertOk()->assertDontSee(route('empleados.index'));

        $this->actingAs($this->admin)->get('/')->assertSee(route('empleados.index'));
        $this->get(route('empleados.index'))->assertOk()->assertSee('Rol'); // filtro por rol
    }

    public function test_la_cuenta_depende_del_cargo(): void
    {
        $this->actingAs($this->admin)->get('/empleados/create')->assertOk()
            ->assertSee('Cuenta de usuario')->assertDontSee('name="crear_cuenta"', false);

        // Vendedor: sin cuenta, aunque lleguen datos de cuenta.
        $this->post('/empleados', $this->formulario(['cargo_id' => $this->vendedor->id]))->assertSessionHasNoErrors()->assertSessionHas('status');
        $empleado = Empleado::whereHas('persona', fn ($p) => $p->where('dni', '0601199900111'))->firstOrFail();
        $this->assertNull($empleado->usuario);

        // Pasa a Bodeguero: la cuenta es obligatoria y se crea al guardar.
        $this->get(route('empleados.edit', $empleado->id))->assertOk();
        $this->from(route('empleados.edit', $empleado->id))
            ->put(route('empleados.update', $empleado->id), $this->formulario(['usuario' => '', 'email' => '', 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasErrors(['usuario', 'email', 'password']);
        $this->put(route('empleados.update', $empleado->id), $this->formulario())
            ->assertRedirect(route('empleados.show', $empleado->id));

        $this->get(route('empleados.show', $empleado->id))->assertSee('pgomez')->assertSee('Bodeguero');
    }

    public function test_errores_por_campo(): void
    {
        $this->actingAs($this->admin)->from('/empleados/create')
            ->post('/empleados', $this->formulario(['usuario' => '', 'email' => '', 'password' => 'abc', 'password_confirmation' => 'xyz']))
            ->assertRedirect('/empleados/create')->assertSessionHasErrors(['usuario', 'email', 'password']);
    }

    public function test_baja_cierra_la_sesion_abierta_del_empleado(): void
    {
        $vendedor = $this->crearUsuario(rol: 'Cajero');

        // El vendedor tiene una sesión abierta...
        $this->actingAs($vendedor)->get('/')->assertOk();

        // ...el administrador lo da de baja...
        $this->actingAs($this->admin)->delete(route('empleados.destroy', $vendedor->empleado_id))
            ->assertRedirect(route('empleados.index'));
        $this->get('/empleados?ver=eliminados', ['X-Requested-With' => 'XMLHttpRequest'])->assertSee('sin acceso')->assertDontSee('<html', false);

        // ...y su siguiente petición lo saca del sistema.
        $this->actingAs($vendedor)->get('/')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $vendedor->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dni_de_otra_persona_pide_confirmar_en_pantalla(): void
    {
        $dni = $this->admin->empleado->persona->dni;
        $this->actingAs($this->admin)->from('/empleados/create')->followingRedirects()
            ->post('/empleados', $this->formulario(['dni' => $dni]))->assertSee('Esta persona ya es empleado');

        $this->post('/clientes', ['tipo' => 'natural', 'dni' => '0601199500101', 'primer_nombre' => 'María', 'primer_apellido' => 'Rodríguez', 'fecha_nacimiento' => '1990-01-01', 'telefonos' => ['9999-1111']]);
        $this->from('/empleados/create')->followingRedirects()->post('/empleados', $this->formulario(['dni' => '0601199500101']))
            ->assertOk()->assertSee('Este DNI ya es de María Rodríguez')->assertSee('name="confirmar_dni" value="0601199500101"', false);
        // Con otro error, la confirmación no se pierde.
        $this->from('/empleados/create')->followingRedirects()
            ->post('/empleados', $this->formulario(['dni' => '0601199500101', 'confirmar_dni' => '0601199500101', 'cargo_id' => '']))
            ->assertSee('type="hidden" name="confirmar_dni" value="0601199500101"', false);

        $this->post('/empleados', $this->formulario(['dni' => '0601199500101', 'confirmar_dni' => '0601199500101']))->assertSessionHasNoErrors();
        $empleado = Empleado::latest('id')->firstOrFail();
        $this->assertSame('María', $empleado->persona->primer_nombre);
        $this->get(route('empleados.edit', $empleado->id))->assertOk()->assertSee('15/01/2026')->assertDontSee('name="fecha_contratacion"', false);
    }
}
