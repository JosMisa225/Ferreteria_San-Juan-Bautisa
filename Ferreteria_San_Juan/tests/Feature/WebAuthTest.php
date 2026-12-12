<?php

namespace Tests\Feature;

use App\Models\User;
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

    public function test_login_web_valido_inicia_sesion(): void
    {
        $user = User::factory()->create(['password' => 'secreto123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secreto123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertOk()->assertSee($user->name);
    }

    public function test_login_web_invalido_muestra_error(): void
    {
        $user = User::factory()->create(['password' => 'secreto123']);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'mala'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_web_cierra_la_sesion(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
