<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class TraduccionTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_mensajes_de_validacion_salen_en_espanol(): void
    {
        $this->actingAs($this->crearUsuario())
            ->post(route('vehiculos.store'), [])
            ->assertSessionHasErrors(['placa' => 'El campo placa es obligatorio.']);
    }

    public function test_no_falta_ninguna_regla_de_laravel(): void
    {
        $original = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
        $reglas = fn (array $textos) => array_keys(Arr::dot(Arr::except($textos, ['custom', 'attributes'])));

        $this->assertSame([], array_values(array_diff($reglas($original), $reglas(require lang_path('es/validation.php')))));
    }
}
