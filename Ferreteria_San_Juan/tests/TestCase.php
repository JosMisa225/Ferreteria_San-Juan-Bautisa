<?php

namespace Tests;

use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use App\Services\InicializacionSistema;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /**
     * Administrador inicial de pruebas (se crea una vez por prueba).
     */
    private ?User $bodegaDePrueba = null;

    /** Cuenta con rol Bodeguero: marca las entregas a domicilio con lo que reportan los repartidores. */
    protected function bodega(): User
    {
        return $this->bodegaDePrueba ??= $this->crearUsuario(rol: Rol::BODEGUERO);
    }

    protected function administrador(): User
    {
        return User::where('email', 'admin@pruebas.test')->first()
            ?? app(InicializacionSistema::class)->crearAdministrador([
                'usuario' => 'admin',
                'email' => 'admin@pruebas.test',
                'password' => 'admin-pruebas',
                'nombre' => 'Admin',
                'apellido' => 'Pruebas',
                'dni' => '0000000000001',
            ]);
    }

    /**
     * Crea un usuario real con su Persona y Empleado, registrados por el administrador.
     * Es Administrador, salvo que se indique otro rol.
     * Al terminar no deja ningún usuario autenticado.
     */
    protected function crearUsuario(array $atributos = [], string $rol = Rol::ADMINISTRADOR): User
    {
        $admin = $this->administrador();

        try {
            Auth::setUser($admin);

            $persona = Persona::create([
                'dni' => (string) fake()->unique()->numerify('#############'),
                'primer_nombre' => fake()->firstName(),
                'primer_apellido' => fake()->lastName(),
            ]);
            $empleado = Empleado::create([
                'persona_id' => $persona->id,
                'cargo_id' => Cargo::firstOrCreate(['nombre' => 'Vendedor'])->id,
                'fecha_contratacion' => now()->toDateString(),
            ]);

            return User::create(array_merge([
                'name' => 'usuario_'.Str::lower(Str::random(6)),
                'email' => fake()->unique()->safeEmail(),
                'password' => 'password',
                'empleado_id' => $empleado->id,
                'rol_id' => Rol::firstOrCreate(['nombre' => $rol])->id,
            ], $atributos));
        } finally {
            Auth::forgetGuards();
        }
    }
}
