<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CuentasPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Qué puede hacer cada rol (config/permisos.php), en la web y en la API. */
class PermisosTest extends TestCase
{
    use RefreshDatabase;

    private const CAJERO = 'Cajero';

    private const BODEGUERO = 'Bodeguero';

    /** Siembra todos los datos de prueba con sus cuentas. */
    private function sembrar(): void
    {
        config([
            'ferreteria.admin' => [
                'usuario' => 'admin', 'email' => 'admin@ferreteria.test', 'password' => 'clave-de-prueba',
                'nombre' => 'Administrador', 'apellido' => 'del Sistema', 'dni' => '0801199900001',
            ],
            'ferreteria.cuentas_prueba_password' => 'clave-de-prueba-1',
        ]);
        $this->seed();
    }

    /** @return array<string, array{string, list<string>, list<string>}> rol, permitido, prohibido */
    public static function matriz(): array
    {
        return [
            'cajero' => [self::CAJERO,
                ['dashboard', 'ventas.index', 'ventas.show', 'ventas.store', 'cotizaciones.update', 'cotizaciones.pdf', 'clientes.update',
                    'direcciones.store', 'pedidos.entregar', 'pedidos.cancelar', 'productos.show', 'rutas.show', 'vehiculos.index'],
                ['ventas.anular', 'ventas.edit', 'ventas.update', 'ventas.destroy', 'ventas.restore', 'cai.index', 'empleados.index',
                    'productos.store', 'productos.edit', 'compras.index', 'proveedores.index', 'inventario.index', 'rutas.iniciar', 'vehiculos.store',
                    'pedidos.ruta', 'pedidos.ruta-nueva', 'pedidos.no-recibido', 'marcas.index',
                    'clientes.destroy', 'clientes.restore', 'cotizaciones.destroy', 'cotizaciones.restore', 'pedidos.destroy', 'pedidos.restore'],
            ],
            'bodeguero' => [self::BODEGUERO,
                ['dashboard', 'productos.index', 'productos.show', 'rutas.iniciar', 'rutas.finalizar', 'vehiculos.index',
                    'clientes.show', 'pedidos.show', 'pedidos.preparar', 'pedidos.ruta', 'pedidos.entregar', 'rutas.cancelar',
                    'compras.index', 'compras.show', 'compras.store', 'buscar.proveedores', 'inventario.index', 'inventario.store'],
                ['vehiculos.store', 'vehiculos.update', 'vehiculos.destroy', 'pedidos.no-recibido', 'marcas.store', 'ventas.index', 'ventas.store', 'cotizaciones.index', 'cai.index', 'empleados.index', 'clientes.store',
                    'direcciones.edit', 'pedidos.store', 'pedidos.cancelar', 'pedidos.destroy',
                    'productos.store', 'productos.destroy', 'proveedores.index', 'proveedores.store', 'rutas.destroy', 'rutas.restore',
                    'compras.edit', 'compras.update', 'compras.destroy', 'compras.restore',
                    'inventario.edit', 'inventario.update', 'inventario.destroy', 'inventario.restore'],
            ],
            'repartidor' => ['Repartidor',
                ['dashboard', 'rutas.index', 'rutas.show', 'pedidos.show', 'pedidos.entregar', 'pedidos.no-recibido'],
                ['rutas.store', 'rutas.iniciar', 'rutas.finalizar', 'pedidos.index', 'pedidos.store', 'pedidos.preparar', 'pedidos.cancelar',
                    'productos.index', 'compras.index', 'proveedores.index', 'inventario.index', 'vehiculos.index', 'clientes.index', 'ventas.index'],
            ],
        ];
    }

    #[DataProvider('matriz')]
    public function test_cada_rol_usa_solo_lo_suyo(string $rol, array $permitido, array $prohibido): void
    {
        $usuario = $this->crearUsuario(rol: $rol);

        foreach ($permitido as $ruta) {
            $this->assertTrue($usuario->puedeUsar($ruta), "$rol debería poder usar $ruta");
        }
        foreach ($prohibido as $ruta) {
            $this->assertFalse($usuario->puedeUsar($ruta), "$rol no debería poder usar $ruta");
        }
    }

    /** @return array<string, array{string}> */
    public static function roles(): array
    {
        return ['cajero' => [self::CAJERO], 'bodeguero' => [self::BODEGUERO]];
    }

    /** Se llama de verdad a cada ruta prohibida, en la web y en la API. */
    #[DataProvider('roles')]
    public function test_las_rutas_prohibidas_responden_403(string $rol): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $usuario = $this->crearUsuario(rol: $rol);
        $probadas = 0;

        foreach (Route::getRoutes() as $ruta) {
            $nombre = str_replace('api.', '', (string) $ruta->getName());
            if (! in_array('permiso', $ruta->gatherMiddleware(), true) || $usuario->puedeUsar($nombre)) {
                continue;
            }
            $api = str_starts_with($ruta->uri(), 'api/');
            $api ? Sanctum::actingAs($usuario) : $this->actingAs($usuario, 'web');
            $this->json($ruta->methods()[0], '/'.preg_replace('/\{\w+\}/', '1', $ruta->uri()))
                ->assertForbidden()
                ->assertJsonPath('message', 'Su rol no tiene permiso para esta acción.');
            $probadas++;
        }

        $this->assertGreaterThan(50, $probadas);
    }

    public function test_toda_ruta_privada_comprueba_el_permiso(): void
    {
        foreach (Route::getRoutes() as $ruta) {
            $middleware = $ruta->gatherMiddleware();
            if (array_intersect(['auth', 'auth:sanctum'], $middleware)) {
                $this->assertContains('permiso', $middleware, $ruta->uri());
                $this->assertNotEmpty($ruta->getName(), $ruta->uri().' necesita nombre para comprobar el permiso');
            }
        }
    }

    public function test_un_rol_sin_permisos_definidos_solo_ve_el_inicio(): void
    {
        $this->actingAs($this->crearUsuario(rol: 'Rol nuevo'));

        $this->get('/')->assertOk()->assertDontSee('Ventas de hoy');
        $this->get('/productos')->assertForbidden()->assertSee('No tiene permiso')->assertSee('Volver al inicio');
    }

    public function test_el_panel_oculta_las_ventas_al_bodeguero(): void
    {
        $bodeguero = $this->crearUsuario(rol: self::BODEGUERO);
        $this->actingAs($bodeguero)->get('/')->assertOk()
            ->assertDontSee('Ventas de hoy')->assertDontSee('Nueva venta')->assertDontSee('CAI')
            ->assertSee('Pedidos pendientes');

        Sanctum::actingAs($bodeguero);
        $this->getJson('/api/panel')->assertOk()
            ->assertJsonPath('data.ventas_hoy', null)->assertJsonPath('data.ventas_mes', null)->assertJsonPath('data.aviso_cai', null);

        // El cajero sí ve el aviso, sin enlace a un módulo que no puede abrir.
        $this->actingAs($this->crearUsuario(rol: self::CAJERO), 'web')->get('/')->assertOk()
            ->assertSee('Ventas de hoy')->assertSee('No hay un CAI vigente')->assertDontSee('Revisar CAI');
    }

    /** Recorre desde el inicio todos los enlaces y botones: ninguno debe llevar a un 403. */
    #[DataProvider('roles')]
    public function test_ninguna_pantalla_ofrece_algo_prohibido(string $rol): void
    {
        $this->sembrar();
        $usuario = User::whereHas('rol', fn ($r) => $r->where('nombre', $rol))->firstOrFail();
        $this->actingAs($usuario);

        $cola = [url('/')];
        $vistas = [];
        while ($pagina = array_shift($cola)) {
            $vistas[$pagina] = true;
            $html = $this->get($pagina)->assertOk()->getContent();

            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8">'.$html);
            foreach ($dom->getElementsByTagName('a') as $a) {
                $enlace = strtok($a->getAttribute('href'), '#');
                if ($enlace && str_starts_with($enlace, url('/')) && ! isset($vistas[$enlace]) && ! in_array($enlace, $cola, true)) {
                    $cola[] = $enlace;
                }
            }
            foreach ($dom->getElementsByTagName('form') as $form) {
                $metodo = strtoupper($form->getAttribute('method') ?: 'GET');
                foreach ($form->getElementsByTagName('input') as $campo) {
                    $metodo = $campo->getAttribute('name') === '_method' ? $campo->getAttribute('value') : $metodo;
                }
                $nombre = Route::getRoutes()->match(Request::create($form->getAttribute('action'), $metodo))->getName();
                $this->assertTrue($usuario->puedeUsar($nombre), "$pagina ofrece $nombre a $rol");
            }
        }

        $this->assertGreaterThan(40, count($vistas));
    }

    public function test_seeder_crea_las_cuentas_una_sola_vez(): void
    {
        $this->sembrar();
        $this->seed(CuentasPruebaSeeder::class);

        $this->assertSame(5, User::count()); // administrador + 4
        $this->assertSame(self::BODEGUERO, User::where('name', 'julio')->first()->rol->nombre);
        $this->assertSame(self::CAJERO, User::where('name', 'oscar')->first()->rol->nombre);
        $this->assertSame('Repartidor', User::where('name', 'rosa')->first()->rol->nombre);
        $this->assertNull(User::where('name', 'laura')->first()); // vendedora: sin cuenta
        $this->assertSame('Repartidor', User::where('name', 'kevin')->first()->rol->nombre);
        $this->assertTrue(Hash::check('clave-de-prueba-1', User::where('name', 'oscar')->first()->password));
    }
}
