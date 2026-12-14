<?php

namespace Tests\Feature;

use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use App\Services\InicializacionSistema;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class InicializacionSistemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ferreteria.admin' => [
            'usuario' => 'admin',
            'email' => 'admin@ferreteria.test',
            'password' => 'clave-de-prueba',
            'nombre' => 'Administrador',
            'apellido' => 'del Sistema',
            'dni' => '0801199900001',
        ]]);
    }

    public function test_seeder_crea_administrador_con_empleado_persona_y_rol(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame('Administrador', $admin->rol->nombre);
        $this->assertSame('Administrador', $admin->empleado->cargo->nombre);
        $this->assertSame('0801199900001', $admin->empleado->persona->dni);
        $this->assertTrue($admin->empleado->usuario->is($admin));

        // Auditoría: todo lo creó el propio administrador.
        $this->assertSame($admin->id, $admin->empleado->created_by);
        $this->assertSame($admin->id, $admin->empleado->persona->created_by);
        $this->assertSame($admin->id, $admin->rol->created_by);

        $this->assertSame(6, Cargo::count());
        $this->assertSame(3, Rol::count());
        $this->assertFalse(Auth::check(), 'El seeder no debe dejar un actor autenticado.');
    }

    public function test_seeder_es_idempotente(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, User::count());
        $this->assertSame(6, Cargo::count());
    }

    public function test_el_administrador_puede_iniciar_sesion_en_la_api(): void
    {
        $this->seed();

        $this->postJson('/api/login', ['email' => 'admin@ferreteria.test', 'password' => 'clave-de-prueba'])
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@ferreteria.test');
    }

    public function test_la_inicializacion_solo_se_permite_sin_usuarios(): void
    {
        $this->seed();

        $this->expectException(\LogicException::class);
        app(InicializacionSistema::class)->crearAdministrador(config('ferreteria.admin'));
    }

    public function test_empleado_admite_una_sola_persona_1_a_1(): void
    {
        $this->seed();
        $persona = User::firstOrFail()->empleado->persona;
        Auth::setUser(User::firstOrFail());

        $this->expectException(QueryException::class);
        Empleado::create([
            'persona_id' => $persona->id,
            'cargo_id' => Cargo::where('nombre', 'Vendedor')->value('id'),
            'fecha_contratacion' => now()->toDateString(),
        ]);
    }

    public function test_un_cargo_puede_tener_varios_empleados_1_a_n(): void
    {
        $this->seed();
        Auth::setUser(User::firstOrFail());
        $cargo = Cargo::where('nombre', 'Vendedor')->firstOrFail();
        $antes = $cargo->empleados()->count(); // el seeder de prueba ya puede traer vendedores

        foreach (['0801199900010', '0801199900011'] as $dni) {
            $persona = Persona::create(['dni' => $dni, 'primer_nombre' => 'N', 'primer_apellido' => 'A', 'fecha_nacimiento' => '1990-01-01']);
            Empleado::create(['persona_id' => $persona->id, 'cargo_id' => $cargo->id, 'fecha_contratacion' => now()->toDateString()]);
        }

        $this->assertSame($antes + 2, $cargo->empleados()->count());
    }

    public function test_un_empleado_admite_un_solo_usuario_1_a_1(): void
    {
        $this->seed();
        $admin = User::firstOrFail();

        $this->expectException(QueryException::class);
        User::create([
            'name' => 'otro',
            'email' => 'otro@ferreteria.test',
            'password' => 'x',
            'empleado_id' => $admin->empleado_id,
            'rol_id' => $admin->rol_id,
        ]);
    }
}
