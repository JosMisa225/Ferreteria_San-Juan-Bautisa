<?php

namespace Tests\Feature;

use App\Models\User;
use App\Queries\RutaQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Cada pantalla sin parámetros (listados, formularios de alta) abre sin error
 * para el administrador, con los datos de prueba. Atrapa vistas que esperan
 * una variable que el controlador ya no envía.
 */
class PantallasTest extends TestCase
{
    use RefreshDatabase;

    public function test_toda_pantalla_sin_parametros_abre(): void
    {
        config([
            'ferreteria.admin' => [
                'usuario' => 'admin', 'email' => 'admin@ferreteria.test', 'password' => 'clave-de-prueba',
                'nombre' => 'Administrador', 'apellido' => 'del Sistema', 'dni' => '0801199900001',
            ],
        ]);
        $this->seed();
        $this->actingAs(User::where('email', 'admin@ferreteria.test')->firstOrFail());

        $probadas = 0;
        foreach (Route::getRoutes() as $ruta) {
            $uri = $ruta->uri();
            if (! in_array('GET', $ruta->methods(), true) || str_starts_with($uri, 'api/') || str_contains($uri, '{')
                || ! in_array('auth', $ruta->gatherMiddleware(), true) || str_starts_with($uri, 'buscar/')
                || str_contains($uri, 'siguiente-codigo') || str_contains($uri, 'catalogos') || str_contains($uri, 'disponibilidad')) {
                continue;
            }
            $respuesta = $this->get('/'.$uri);
            // Con todo el personal de reparto ocupado hoy (datos de prueba), Nueva ruta regresa al listado.
            if ($uri === 'rutas/create' && app(RutaQuery::class)->faltaPersonal(today()->toDateString())) {
                $respuesta->assertRedirect(route('rutas.index'))->assertSessionHasErrors('ruta');
            } else {
                $respuesta->assertOk();
            }
            $probadas++;
        }

        $this->assertGreaterThan(25, $probadas);
    }
}
