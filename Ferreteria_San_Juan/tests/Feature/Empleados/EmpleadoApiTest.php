<?php

namespace Tests\Feature\Empleados;

use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmpleadoApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Cargo $bodeguero;

    private Rol $rolBodega;

    private Cargo $vendedor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->administrador();
        try {
            Auth::setUser($this->admin);
            $this->bodeguero = Cargo::firstOrCreate(['nombre' => 'Bodeguero']);
            $this->rolBodega = Rol::firstOrCreate(['nombre' => 'Bodeguero']);
            $this->vendedor = Cargo::firstOrCreate(['nombre' => 'Vendedor']); // cargo sin acceso al sistema
        } finally {
            Auth::forgetGuards();
        }
        Sanctum::actingAs($this->admin);
    }

    /** @return array<string, mixed> */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'dni' => '0601199900111', 'primer_nombre' => 'Pedro', 'primer_apellido' => 'Gómez', 'fecha_nacimiento' => '1990-01-01', 'sexo' => 'M', 'correo' => 'Pedro.Gomez@Example.com',
            'cargo_id' => $this->bodeguero->id, 'fecha_contratacion' => '2026-01-15',
            'crear_cuenta' => true, 'usuario' => 'pgomez', 'email' => 'pgomez@ferreteria.test',
            'password' => 'Bodega2026', 'password_confirmation' => 'Bodega2026', 'rol_id' => $this->rolBodega->id,
        ], $cambios);
    }

    private function crear(array $cambios = []): array
    {
        return $this->postJson('/api/empleados', $this->datos($cambios))->assertCreated()->json('data');
    }

    public function test_solo_administradores(): void
    {
        Sanctum::actingAs($this->crearUsuario(rol: 'Cajero'));
        $this->getJson('/api/empleados')->assertForbidden();
        $this->postJson('/api/empleados', $this->datos())->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/empleados')->assertUnauthorized();
    }

    public function test_crea_empleado_con_cuenta_y_audita(): void
    {
        $data = $this->crear(['created_by' => 999]);

        $this->assertSame('Pedro Gómez', $data['persona']['nombre_completo']);
        $this->assertSame('pedro.gomez@example.com', $data['persona']['correo']);
        $this->assertSame('Bodeguero', $data['cargo']['nombre']);
        $this->assertSame('pgomez', $data['cuenta']['usuario']);
        $this->assertSame('Bodeguero', $data['cuenta']['rol']['nombre']);
        $this->assertArrayNotHasKey('password', $data['cuenta']);
        $this->assertSame($this->admin->id, $data['created_by']);

        $usuario = User::where('name', 'pgomez')->firstOrFail();
        $this->assertTrue(Hash::check('Bodega2026', $usuario->password));

        // La nueva cuenta inicia sesión en la API.
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/login', ['email' => 'pgomez@ferreteria.test', 'password' => 'Bodega2026'])
            ->assertOk()->assertJsonPath('user.rol', 'Bodeguero');
    }

    public function test_sin_cuenta_y_validaciones(): void
    {
        // Un cargo con acceso exige la cuenta, aunque se pida no crearla.
        $this->postJson('/api/empleados', $this->datos(['crear_cuenta' => false, 'usuario' => '', 'email' => '', 'password' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors(['usuario', 'email', 'password']);

        // Un cargo sin acceso no tiene cuenta: los datos de cuenta se ignoran.
        $data = $this->crear(['cargo_id' => $this->vendedor->id, 'usuario' => 'x', 'password' => '']);
        $this->assertNull($data['cuenta']);

        $this->postJson('/api/empleados', $this->datos([
            'dni' => '0601-1999', 'primer_nombre' => '', 'fecha_nacimiento' => '', 'cargo_id' => 999, 'fecha_contratacion' => now()->addDay()->toDateString(),
            'usuario' => 'Con Espacio', 'email' => 'admin@pruebas.test', 'password' => 'corta', 'rol_id' => null,
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'dni', 'primer_nombre', 'fecha_nacimiento', 'cargo_id', 'fecha_contratacion',
        ]);
        $this->postJson('/api/empleados', $this->datos(['dni' => '0601199900333', 'correo' => null, 'usuario' => 'Con Espacio', 'email' => 'admin@pruebas.test', 'password' => 'corta']))
            ->assertUnprocessable()->assertJsonValidationErrors(['usuario', 'email', 'password']);

        // El mismo DNI ya es empleado.
        $this->postJson('/api/empleados', $this->datos(['usuario' => 'otro', 'email' => 'otro@ferreteria.test']))
            ->assertUnprocessable()->assertJsonValidationErrors('dni');
    }

    public function test_reutiliza_la_persona_de_un_cliente_solo_si_se_confirma(): void
    {
        $persona = $this->comoActorAdmin(fn () => Persona::create(['dni' => '0601199500101', 'primer_nombre' => 'María', 'primer_apellido' => 'Rodríguez', 'fecha_nacimiento' => '1990-01-01', 'correo' => 'maria@example.com']));

        $datos = ['dni' => '0601199500101', 'primer_nombre' => 'Otro', 'primer_apellido' => 'Nombre', 'fecha_nacimiento' => '1990-01-01', 'correo' => 'otro@example.com'];

        foreach ([[], ['confirmar_dni' => '0601199900111']] as $sinConfirmar) {
            $this->postJson('/api/empleados', $this->datos($datos + $sinConfirmar))
                ->assertUnprocessable()->assertJsonValidationErrors(['dni' => 'María Rodríguez', 'confirmar_dni']);
        }
        $this->assertSame(1, Empleado::count());

        $data = $this->crear($datos + ['confirmar_dni' => '0601199500101']);

        $this->assertSame($persona->id, $data['persona']['id']);
        $this->assertSame(['María', 'Rodríguez', 'maria@example.com'], array_values($persona->fresh()->only(['primer_nombre', 'primer_apellido', 'correo'])));
        $this->assertSame(2, Persona::count()); // admin + María, sin duplicar
    }

    public function test_editar_cuenta_y_crearla_si_no_existe(): void
    {
        $id = $this->crear()['id'];
        $usuario = User::where('name', 'pgomez')->firstOrFail();
        $usuario->createToken('api');

        // Contraseña vacía: se conserva y no se revocan tokens.
        $this->putJson("/api/empleados/{$id}", $this->datos(['password' => '', 'password_confirmation' => '', 'segundo_apellido' => 'Ruiz']))
            ->assertOk()->assertJsonPath('data.persona.nombre_completo', 'Pedro Gómez Ruiz')->assertJsonPath('data.updated_by', $this->admin->id);
        $this->assertTrue(Hash::check('Bodega2026', $usuario->fresh()->password));
        $this->assertSame(1, $usuario->tokens()->count());

        // Contraseña nueva: se revocan sus tokens.
        $this->putJson("/api/empleados/{$id}", $this->datos(['password' => 'Nueva2027x', 'password_confirmation' => 'Nueva2027x']))->assertOk();
        $this->assertTrue(Hash::check('Nueva2027x', $usuario->fresh()->password));
        $this->assertSame(0, $usuario->tokens()->count());

        // Un empleado sin cuenta que pasa a un cargo con acceso debe recibir una.
        $sinCuenta = $this->crear(['dni' => '0601199900222', 'correo' => null, 'cargo_id' => $this->vendedor->id])['id'];
        $this->putJson("/api/empleados/{$sinCuenta}", $this->datos(['dni' => '0601199900222', 'correo' => null, 'usuario' => '', 'email' => '', 'password' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors(['usuario', 'email', 'password']);
        $this->putJson("/api/empleados/{$sinCuenta}", $this->datos([
            'dni' => '0601199900222', 'correo' => null, 'usuario' => 'repartidor', 'email' => 'repartidor@ferreteria.test',
        ]))->assertOk()->assertJsonPath('data.cuenta.usuario', 'repartidor');

        // El DNI no puede pasar a ser el de otra persona.
        $this->putJson("/api/empleados/{$sinCuenta}", $this->datos(['dni' => '0601199900111', 'usuario' => 'repartidor', 'email' => 'repartidor@ferreteria.test']))
            ->assertUnprocessable()->assertJsonValidationErrors('dni');
    }

    public function test_baja_corta_el_acceso_y_restaurar_lo_devuelve(): void
    {
        $id = $this->crear()['id'];
        $usuario = User::where('name', 'pgomez')->firstOrFail();
        $token = $usuario->createToken('api')->plainTextToken;

        $this->deleteJson("/api/empleados/{$id}")->assertNoContent();
        $this->assertSame($this->admin->id, Empleado::withTrashed()->find($id)->deleted_by);
        $this->assertSame(0, $usuario->tokens()->count());
        $this->assertNotNull(User::find($usuario->id)); // la cuenta no se borra
        $this->getJson('/api/empleados?ver=eliminados')->assertJsonPath('meta.total', 1);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/login', ['email' => 'pgomez@ferreteria.test', 'password' => 'Bodega2026'])->assertUnauthorized();

        Sanctum::actingAs($this->admin);
        $this->postJson("/api/empleados/{$id}/restaurar")->assertOk()->assertJsonPath('data.cuenta.activa', true);
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/login', ['email' => 'pgomez@ferreteria.test', 'password' => 'Bodega2026'])->assertOk();
    }

    public function test_un_administrador_no_se_quita_su_acceso(): void
    {
        $propio = $this->admin->empleado_id;

        $this->deleteJson("/api/empleados/{$propio}")->assertUnprocessable()->assertJsonValidationErrors('empleado');

        $persona = $this->admin->empleado->persona;
        $this->putJson("/api/empleados/{$propio}", [
            'dni' => $persona->dni, 'primer_nombre' => $persona->primer_nombre, 'primer_apellido' => $persona->primer_apellido, 'fecha_nacimiento' => '1990-01-01',
            'cargo_id' => $this->bodeguero->id, 'fecha_contratacion' => '2026-01-01',
            'usuario' => $this->admin->name, 'email' => $this->admin->email,
        ])->assertUnprocessable()->assertJsonValidationErrors('cargo_id');
        $this->assertTrue($this->admin->fresh()->esAdministrador());
    }

    public function test_busca_filtra_y_pagina(): void
    {
        $this->crear();
        $this->crear(['dni' => '0601199900222', 'primer_nombre' => 'Ana', 'primer_apellido' => 'Zelaya', 'fecha_nacimiento' => '1990-01-01', 'correo' => null, 'cargo_id' => $this->vendedor->id]);

        $this->getJson('/api/empleados?q=pgomez')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/empleados?q=zelaya')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/empleados?cuenta=sin')->assertJsonPath('meta.total', 1);
        $this->getJson("/api/empleados?rol_id={$this->rolBodega->id}")->assertJsonPath('meta.total', 1);
        $this->getJson("/api/empleados?cargo_id={$this->bodeguero->id}")->assertJsonPath('meta.total', 1);
        $this->getJson("/api/empleados?cargo_id={$this->vendedor->id}")->assertJsonPath('meta.total', 1);
        $this->getJson('/api/empleados?per_page=10')->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('data.0.persona.primer_apellido', 'Gómez'); // por apellido
    }

    private function comoActorAdmin(callable $accion): mixed
    {
        try {
            Auth::setUser($this->admin);

            return $accion();
        } finally {
            Auth::forgetGuards();
            Sanctum::actingAs($this->admin);
        }
    }

    public function test_nombre_sin_numeros_y_fecha_de_contratacion_fija(): void
    {
        $this->postJson('/api/empleados', $this->datos(['primer_nombre' => 'Pedro2', 'primer_apellido' => 'G0mez', 'fecha_nacimiento' => '1990-01-01']))
            ->assertUnprocessable()->assertJsonValidationErrors(['primer_nombre', 'primer_apellido']);

        $id = $this->crear()['id'];
        $this->putJson("/api/empleados/{$id}", $this->datos(['password' => '', 'password_confirmation' => '', 'fecha_contratacion' => '2020-05-05']))
            ->assertOk()->assertJsonPath('data.fecha_contratacion', '2026-01-15');
    }

    public function test_el_correo_no_puede_ser_de_un_proveedor_ni_de_otra_persona(): void
    {
        $this->comoActorAdmin(fn () => Empresa::create([
            'razon_social' => 'Cementos de Honduras', 'rtn' => '08019015000202', 'correo' => 'ventas@cemento.example',
        ]));

        $this->postJson('/api/empleados', $this->datos(['correo' => 'Ventas@Cemento.example']))
            ->assertUnprocessable()->assertJsonValidationErrors(['correo' => 'Cementos de Honduras']);
        $this->postJson('/api/empleados', $this->datos(['email' => 'ventas@cemento.example']))
            ->assertUnprocessable()->assertJsonValidationErrors(['email' => 'Cementos de Honduras']);

        // El mismo correo como personal y de acceso del mismo empleado sí se permite.
        $data = $this->crear(['correo' => 'pedro@ferreteria.test', 'email' => 'pedro@ferreteria.test']);
        $this->putJson("/api/empleados/{$data['id']}", $this->datos(['correo' => 'pedro@ferreteria.test', 'email' => 'pedro@ferreteria.test']))
            ->assertOk();
    }

    public function test_el_rol_sale_del_cargo_y_vendedor_conductor_y_ayudante_no_tienen_cuenta(): void
    {
        [$bodeguero, $vendedor, $ayudante, $rolCajero, $conductor, $repartidor] = (function () {
            Auth::setUser($this->admin);
            try {
                Rol::firstOrCreate(['nombre' => 'Bodeguero']);

                return [Cargo::firstOrCreate(['nombre' => 'Bodeguero']), Cargo::firstOrCreate(['nombre' => 'Vendedor']),
                    Cargo::firstOrCreate(['nombre' => 'Ayudante']), Rol::firstOrCreate(['nombre' => 'Cajero']),
                    Cargo::firstOrCreate(['nombre' => 'Conductor']), Cargo::firstOrCreate(['nombre' => 'Repartidor'])];
            } finally {
                Auth::forgetGuards();
            }
        })();
        Sanctum::actingAs($this->admin);

        // El rol enviado se ignora: un bodeguero siempre es Bodeguero.
        $data = $this->crear(['cargo_id' => $bodeguero->id, 'rol_id' => $rolCajero->id]);
        $this->assertSame('Bodeguero', $data['cuenta']['rol']['nombre']);

        // Vendedor, Conductor, Repartidor y Ayudante nunca tienen cuenta: aunque se envíen datos de cuenta, no se crea.
        foreach ([$vendedor, $ayudante, $conductor, $repartidor] as $i => $cargo) {
            $sinCuenta = $this->crear(['dni' => '060119990020'.$i, 'correo' => null, 'cargo_id' => $cargo->id, 'usuario' => 'sin'.$i, 'email' => "sin{$i}@ferreteria.test", 'crear_cuenta' => true]);
            $this->assertNull($sinCuenta['cuenta']);
            $this->assertFalse(User::where('name', 'sin'.$i)->exists());
        }

        // Con cuenta, no puede pasar a un cargo sin acceso hasta darla de baja.
        $this->putJson("/api/empleados/{$data['id']}", $this->datos(['cargo_id' => $vendedor->id, 'password' => '', 'password_confirmation' => '']))
            ->assertStatus(422)->assertJsonValidationErrors(['cargo_id' => 'no tiene acceso al sistema']);
    }
}
