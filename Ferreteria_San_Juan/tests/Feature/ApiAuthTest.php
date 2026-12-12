<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_valido_devuelve_token_sin_password(): void
    {
        $user = User::factory()->create(['password' => 'secreto123']);

        $response = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secreto123']);

        $response->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'expires_at', 'user' => ['id', 'name', 'email']])
            ->assertJsonMissingPath('user.password');

        $token = PersonalAccessToken::first();
        $this->assertNotNull($token->expires_at);
        $this->assertTrue($token->expires_at->between(now()->addMinutes(119), now()->addMinutes(121)));
    }

    public function test_login_invalido_devuelve_401_generico(): void
    {
        $user = User::factory()->create(['password' => 'secreto123']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertStatus(401)
            ->assertJson(['message' => 'Credenciales inválidas.']);

        $this->postJson('/api/login', ['email' => 'noexiste@example.com', 'password' => 'incorrecta'])
            ->assertStatus(401)
            ->assertJson(['message' => 'Credenciales inválidas.']);
    }

    public function test_login_valida_campos_con_422(): void
    {
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_limitado_a_6_intentos_por_minuto(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'x'])->assertStatus(401);
        }

        $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'x'])->assertStatus(429);
    }

    public function test_me_sin_token_devuelve_401_json(): void
    {
        // Sin cabecera Accept: la API igual debe responder JSON.
        $this->get('/api/me')->assertStatus(401)->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_me_con_token_valido_devuelve_usuario(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api', ['*'], now()->addHours(2))->plainTextToken;

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonMissingPath('user.password');
    }

    public function test_token_vencido_devuelve_401(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api', ['*'], now()->subMinute())->plainTextToken;

        $this->withToken($token)->getJson('/api/me')->assertStatus(401);
    }

    public function test_logout_revoca_solo_el_token_actual(): void
    {
        $user = User::factory()->create();
        $tokenA = $user->createToken('a', ['*'], now()->addHours(2))->plainTextToken;
        $tokenB = $user->createToken('b', ['*'], now()->addHours(2))->plainTextToken;

        $this->withToken($tokenA)->postJson('/api/logout')->assertNoContent();

        $this->assertSame(1, $user->tokens()->count());
        $this->assertSame('b', $user->tokens()->first()->name);
        $this->assertNull(PersonalAccessToken::findToken($tokenA));
        $this->assertNotNull(PersonalAccessToken::findToken($tokenB));
    }
}
