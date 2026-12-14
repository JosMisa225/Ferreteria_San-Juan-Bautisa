<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_area_privada_redirige_al_login_sin_sesion(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_pantalla_de_login_se_muestra(): void
    {
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión');
    }

    public function test_login_indica_acceso_de_empleados_y_no_ofrece_registro(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Use su correo y contraseña de empleado.')
            ->assertSee('data-ver-clave', false)
            ->assertDontSee('Recordarme')
            ->assertDontSee('Registr');
    }

    public function test_los_errores_se_muestran_dentro_del_formulario(): void
    {
        // Campos vacíos: cada error debajo de su campo, marcado como inválido.
        $this->from('/login')->followingRedirects()->post('/login', ['email' => 'no-es-correo', 'password' => ''])
            ->assertOk()
            ->assertSee('id="password" name="password"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('El campo contraseña es obligatorio.')
            ->assertDontSee('no son correctos');

        // Credenciales malas: aviso general arriba, sin perder el correo escrito.
        $user = $this->crearUsuario(['password' => 'secreto123']);
        $this->from('/login')->followingRedirects()->post('/login', ['email' => $user->email, 'password' => 'mala'])
            ->assertOk()->assertSee('no son correctos')->assertSee('value="'.$user->email.'"', false);
    }

    public function test_login_web_valido_inicia_sesion(): void
    {
        $user = $this->crearUsuario(['password' => 'secreto123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secreto123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertOk()->assertSee($user->name);
    }

    public function test_login_web_invalido_muestra_error(): void
    {
        $user = $this->crearUsuario(['password' => 'secreto123']);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'mala'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_web_cierra_la_sesion(): void
    {
        $user = $this->crearUsuario();

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
