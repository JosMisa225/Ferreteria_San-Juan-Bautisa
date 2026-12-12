<?php

namespace Tests\Feature\Direcciones;

use App\Models\DireccionCliente;
use App\Models\Empresa;
use App\Models\Persona;
use App\Models\Telefono;
use App\Models\User;
use Database\Seeders\DireccionesClientesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class DireccionesClientesSeederTest extends TestCase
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

    public function test_crea_8_direcciones_y_telefonos_auditados(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame(8, DireccionCliente::count());
        $this->assertSame(6, DireccionCliente::distinct()->count('cliente_id'));
        $this->assertSame(0, DireccionCliente::where('created_by', '!=', $admin->id)->count());

        $maria = Persona::where('dni', '0601199500101')->firstOrFail();
        $this->assertSame(['9871-2201', '2782-1101'], $maria->telefonos()->orderBy('id')->pluck('numero')->all());
        $this->assertSame(9, Telefono::whereNotNull('persona_id')->whereHas('persona.cliente')->count());

        // La empresa que también es proveedor conserva solo los teléfonos de ProveedoresSeeder.
        $pacifico = Empresa::where('rtn', '06019012345602')->firstOrFail();
        $this->assertFalse($pacifico->telefonos()->whereIn('numero', ['2782-5501', '9871-5501'])->exists());
        $this->assertFalse(Auth::check());
    }

    public function test_no_duplica_ni_pisa_telefonos_editados(): void
    {
        $this->seed();
        Auth::setUser(User::firstOrFail());
        $maria = Persona::where('dni', '0601199500101')->firstOrFail();
        $maria->telefonos()->first()->delete();
        DireccionCliente::firstOrFail()->delete();
        Auth::forgetGuards();

        $this->seed(DireccionesClientesSeeder::class);

        $this->assertSame(8, DireccionCliente::withTrashed()->count());
        $this->assertSame(1, $maria->telefonos()->count());
    }
}
