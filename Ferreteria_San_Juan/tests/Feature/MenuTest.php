<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menú lateral: las partes de cada módulo se despliegan debajo de él, según el rol. */
class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_modulo_actual_muestra_sus_partes_y_marca_la_activa(): void
    {
        $this->withoutVite();
        $html = $this->actingAs($this->administrador())->get(route('marcas.index'))->assertOk()->getContent();

        // Productos queda como módulo actual («true») y Marcas como la página («page»).
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('productos.index'), '#').'" class="menu-enlace flex-1"[^>]*aria-current="true"#', $html);
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('marcas.index'), '#').'" class="menu-parte"\s+aria-current="page"#', $html);
        // Las partes de otro módulo existen pero empiezan ocultas, con su flecha.
        $this->assertStringContainsString('href="'.route('rutas.index').'" class="menu-parte"', $html);
        $this->assertMatchesRegularExpression('#data-modulo="Pedidos a domicilio"[^>]*aria-expanded="false"#', $html);
    }

    public function test_solo_aparecen_las_partes_que_el_rol_puede_usar(): void
    {
        $this->withoutVite();
        $html = $this->actingAs($this->crearUsuario(rol: 'Cajero'))->get(route('ventas.index'))->assertOk()->getContent();

        $this->assertStringNotContainsString('href="'.route('cai.index').'"', $html);
        $this->assertStringNotContainsString('href="'.route('marcas.index').'"', $html);
        $this->assertStringContainsString('href="'.route('rutas.index').'" class="menu-parte"', $html);
    }
}
