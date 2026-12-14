<?php

namespace Tests\Feature\Productos;

use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Foto del producto (disco local privado) y catálogo del punto de venta.
 */
class ProductoImagenTest extends TestCase
{
    use ConCatalogosDeProducto, RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->usuario = $this->crearUsuario();
        $this->crearCatalogos($this->administrador());
    }

    public function test_sube_cambia_y_quita_la_foto(): void
    {
        $this->actingAs($this->usuario)->post('/productos', $this->datosProducto([
            'imagen' => UploadedFile::fake()->image('martillo.png', 600, 600),
        ]))->assertSessionHasNoErrors();
        $producto = Producto::firstOrFail();
        $primera = $producto->imagen;
        $this->assertStringStartsWith('productos/', $primera);
        Storage::disk('local')->assertExists($primera);

        $this->get(route('productos.show', $producto->id))->assertOk()->assertSee($producto->urlImagen(), false);
        $this->get(route('productos.imagen', $producto->id))->assertOk()->assertHeader('Content-Type', 'image/png');

        // Cambiar la foto borra la anterior.
        $this->put(route('productos.update', $producto->id), $this->datosProducto([
            'imagen' => UploadedFile::fake()->image('nuevo.png', 300, 300),
        ]))->assertSessionHasNoErrors();
        $segunda = $producto->refresh()->imagen;
        $this->assertNotSame($primera, $segunda);
        Storage::disk('local')->assertMissing($primera);

        // Editar sin enviar foto la conserva.
        $this->put(route('productos.update', $producto->id), $this->datosProducto(['nombre' => 'Martillo grande']))->assertSessionHasNoErrors();
        $this->assertSame($segunda, $producto->refresh()->imagen);

        // La foto no se quita: solo se reemplaza por otra (quitar_imagen ya no existe).
        $this->put(route('productos.update', $producto->id), $this->datosProducto(['quitar_imagen' => '1']))->assertSessionHasNoErrors();
        $this->assertSame($segunda, $producto->refresh()->imagen);
        $this->get(route('productos.edit', $producto->id))->assertOk()->assertDontSee('quitar_imagen');
    }

    public function test_valida_el_archivo_y_no_deja_fotos_sueltas(): void
    {
        Sanctum::actingAs($this->usuario);

        $this->post('/api/productos', $this->datosProducto([
            'imagen' => UploadedFile::fake()->create('lista.pdf', 10, 'application/pdf'),
        ]), ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['imagen' => 'JPG, PNG o WebP']);

        $this->post('/api/productos', $this->datosProducto([
            'imagen' => UploadedFile::fake()->image('grande.png')->size(3000),
        ]), ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['imagen' => '2 MB']);

        $this->assertSame([], Storage::disk('local')->allFiles());

        // La API devuelve la URL de la foto, que se pide con el mismo token.
        // (Las pruebas usan PNG: el GD de algunos equipos no genera JPG ni WebP.)
        $url = $this->post('/api/productos', $this->datosProducto([
            'imagen' => UploadedFile::fake()->image('martillo.png', 200, 200),
        ]), ['Accept' => 'application/json'])->assertCreated()->json('data.imagen_url');
        $this->assertStringContainsString('/api/productos/', $url);
        $this->get($url)->assertOk();
    }

    public function test_catalogo_del_punto_de_venta(): void
    {
        $this->comoActor($this->administrador(), function () {
            foreach (range(1, 14) as $i) {
                Producto::create($this->datosProducto(['codigo' => sprintf('CAT-%02d', $i), 'nombre' => "Clavo {$i}"]));
            }
            Producto::create($this->datosProducto(['codigo' => 'TUB-01', 'nombre' => 'Tubo PVC', 'categoria_id' => $this->fontaneria->id]));
        });
        $this->actingAs($this->usuario);

        $this->get('/ventas/create')->assertOk()->assertSee('data-pos', false)->assertSee(route('buscar.catalogo'));

        $pagina = $this->getJson('/buscar/catalogo')->assertOk()->assertJsonCount(12, 'data')->assertJsonPath('siguiente', 2);
        $this->assertSame(['id', 'texto', 'detalle', 'datos', 'imagen', 'categoria', 'nombre', 'codigo'], array_keys($pagina->json('data.0')));
        $this->getJson('/buscar/catalogo?page=2')->assertJsonCount(3, 'data')->assertJsonPath('siguiente', null);
        $this->getJson("/buscar/catalogo?categoria_id={$this->fontaneria->id}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'TUB-01');
        $this->getJson('/buscar/catalogo?q=clavo 7')->assertJsonCount(1, 'data');
        $this->getJson('/buscar/catalogo?page=0')->assertUnprocessable();
    }
}
