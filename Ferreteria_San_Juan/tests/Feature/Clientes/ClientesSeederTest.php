<?php

namespace Tests\Feature\Clientes;

use App\Models\Cliente;
use App\Models\User;
use Database\Seeders\ClientesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ClientesSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ferreteria.admin' => [
            'usuario' => 'admin', 'email' => 'admin@ferreteria.test', 'password' => 'clave-de-prueba',
            'nombre' => 'Administrador', 'apellido' => 'del Sistema', 'dni' => '0801199900001',
        ]]);
    }

    public function test_crea_7_naturales_y_3_juridicos_auditados(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame(7, Cliente::whereNotNull('persona_id')->count());
        $this->assertSame(3, Cliente::whereNotNull('empresa_id')->count());
        $this->assertSame(0, Cliente::where('created_by', '!=', $admin->id)->count());
        $this->assertSame(0, Cliente::whereNotNull('persona_id')->whereNotNull('empresa_id')->count());
        $this->assertFalse(Auth::check());
    }

    public function test_es_idempotente_incluso_con_clientes_en_la_papelera(): void
    {
        $this->seed();
        Auth::setUser(User::firstOrFail());
        Cliente::firstOrFail()->delete();
        Auth::forgetGuards();

        $this->seed(ClientesSeeder::class);

        $this->assertSame(10, Cliente::withTrashed()->count());
        $this->assertSame(9, Cliente::count());
    }
}
