<?php

use App\Http\Controllers\BuscadorController;
use App\Http\Controllers\ProductoImagenController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CaiController;
use App\Http\Controllers\Web\CategoriaController;
use App\Http\Controllers\Web\ClienteController;
use App\Http\Controllers\Web\CompraController;
use App\Http\Controllers\Web\CotizacionController;
use App\Http\Controllers\Web\DireccionController;
use App\Http\Controllers\Web\EmpleadoController;
use App\Http\Controllers\Web\InventarioController;
use App\Http\Controllers\Web\MarcaController;
use App\Http\Controllers\Web\MetodoPagoController;
use App\Http\Controllers\Web\PanelController;
use App\Http\Controllers\Web\PedidoController;
use App\Http\Controllers\Web\ProductoController;
use App\Http\Controllers\Web\ProveedorController;
use App\Http\Controllers\Web\ReporteController;
use App\Http\Controllers\Web\RutaController;
use App\Http\Controllers\Web\UnidadMedidaController;
use App\Http\Controllers\Web\VehiculoController;
use App\Http\Controllers\Web\VentaController;
use Illuminate\Support\Facades\Route;

// Solo para visitantes sin sesión.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.attempt');
});

// Área privada: requiere sesión iniciada. Cada rol usa solo lo que permite config/permisos.php.
Route::middleware(['auth', 'acceso', 'permiso'])->group(function () {
    Route::get('/', PanelController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Buscadores de los formularios: {data: [{id, texto, detalle, datos}]}.
    foreach (['clientes', 'productos', 'catalogo', 'proveedores', 'direcciones', 'marcas'] as $tipo) {
        Route::get("/buscar/$tipo", [BuscadorController::class, $tipo])->name("buscar.$tipo");
    }

    // Productos (SSR). La papelera es el filtro ver=eliminados del listado.
    Route::get('/productos/siguiente-codigo', [ProductoController::class, 'siguienteCodigo'])->name('productos.siguiente-codigo');
    Route::get('/productos/{producto}/imagen', ProductoImagenController::class)->whereNumber('producto')->name('productos.imagen');
    Route::post('/productos/{producto}/restaurar', [ProductoController::class, 'restore'])
        ->whereNumber('producto')->name('productos.restore');
    Route::resource('productos', ProductoController::class)
        ->where(['producto' => '[0-9]+']);

    // Marcas de productos (SSR). Papelera: ver=eliminados.
    Route::post('/marcas/{marca}/restaurar', [MarcaController::class, 'restore'])
        ->whereNumber('marca')->name('marcas.restore');
    Route::resource('marcas', MarcaController::class)
        ->where(['marca' => '[0-9]+']);

    Route::post('/categorias/{categoria}/restaurar', [CategoriaController::class, 'restore'])
        ->whereNumber('categoria')->name('categorias.restore');
    Route::resource('categorias', CategoriaController::class)
        ->where(['categoria' => '[0-9]+']);

    // Unidades de medida y métodos de pago (solo administrador). Papelera: ver=eliminados.
    Route::post('/unidades/{unidad}/restaurar', [UnidadMedidaController::class, 'restore'])
        ->whereNumber('unidad')->name('unidades.restore');
    Route::resource('unidades', UnidadMedidaController::class)
        ->parameters(['unidades' => 'unidad'])
        ->where(['unidad' => '[0-9]+']);
    Route::post('/metodos-pago/{metodo}/restaurar', [MetodoPagoController::class, 'restore'])
        ->whereNumber('metodo')->name('metodos-pago.restore');
    Route::resource('metodos-pago', MetodoPagoController::class)
        ->parameters(['metodos-pago' => 'metodo'])
        ->where(['metodo' => '[0-9]+']);

    // Reportes (solo administrador): GET con filtros de fecha; se imprimen desde el navegador.
    Route::get('/reportes', ReporteController::class)->name('reportes.index');

    // Clientes (SSR). Papelera: ver=eliminados.
    Route::post('/clientes/{cliente}/restaurar', [ClienteController::class, 'restore'])
        ->whereNumber('cliente')->name('clientes.restore');
    Route::resource('clientes', ClienteController::class)
        ->where(['cliente' => '[0-9]+']);

    // Direcciones de entrega: se manejan desde el detalle del cliente (sin listado propio).
    // Su papelera también se ve en el detalle del cliente.
    Route::post('/direcciones/{direccion}/restaurar', [DireccionController::class, 'restore'])
        ->whereNumber('direccion')->name('direcciones.restore');
    Route::resource('direcciones', DireccionController::class)
        ->except(['index', 'show'])
        ->parameters(['direcciones' => 'direccion'])
        ->where(['direccion' => '[0-9]+']);

    // Cotizaciones (SSR). Papelera: ver=eliminados.
    Route::get('/cotizaciones/{cotizacion}/imprimir', [CotizacionController::class, 'imprimir'])
        ->whereNumber('cotizacion')->name('cotizaciones.imprimir');
    Route::get('/cotizaciones/{cotizacion}/pdf', [CotizacionController::class, 'pdf'])
        ->whereNumber('cotizacion')->name('cotizaciones.pdf');
    Route::post('/cotizaciones/{cotizacion}/restaurar', [CotizacionController::class, 'restore'])
        ->whereNumber('cotizacion')->name('cotizaciones.restore');
    Route::resource('cotizaciones', CotizacionController::class)
        ->parameters(['cotizaciones' => 'cotizacion'])
        ->where(['cotizacion' => '[0-9]+']);

    // Ventas (SSR). Papelera: ver=eliminados.
    Route::get('/ventas/{venta}/factura', [VentaController::class, 'factura'])
        ->whereNumber('venta')->name('ventas.factura');
    Route::get('/ventas/{venta}/factura/pdf', [VentaController::class, 'facturaPdf'])
        ->whereNumber('venta')->name('ventas.factura-pdf');
    Route::post('/ventas/{venta}/anular', [VentaController::class, 'anular'])
        ->whereNumber('venta')->name('ventas.anular');
    Route::post('/ventas/{venta}/restaurar', [VentaController::class, 'restore'])
        ->whereNumber('venta')->name('ventas.restore');
    // Editar solo corrige el cobro y la observación; los productos no cambian.
    Route::resource('ventas', VentaController::class)
        ->where(['venta' => '[0-9]+']);

    // CAI (SSR). Papelera: ver=eliminados.
    Route::post('/cai/{cai}/activar', [CaiController::class, 'activar'])
        ->whereNumber('cai')->name('cai.activar');
    Route::post('/cai/{cai}/restaurar', [CaiController::class, 'restore'])
        ->whereNumber('cai')->name('cai.restore');
    Route::resource('cai', CaiController::class)
        ->where(['cai' => '[0-9]+']);

    // Proveedores (SSR). Papelera: ver=eliminados.
    Route::post('/proveedores/{proveedor}/restaurar', [ProveedorController::class, 'restore'])
        ->whereNumber('proveedor')->name('proveedores.restore');
    // La misma empresa también como cliente (con sus datos y teléfonos).
    Route::post('/proveedores/{proveedor}/cliente', [ProveedorController::class, 'hacerCliente'])
        ->whereNumber('proveedor')->name('proveedores.cliente');
    Route::resource('proveedores', ProveedorController::class)
        ->parameters(['proveedores' => 'proveedor'])
        ->where(['proveedor' => '[0-9]+']);

    // Compras a proveedores (SSR). Papelera: ver=eliminados.
    Route::post('/compras/{compra}/restaurar', [CompraController::class, 'restore'])
        ->whereNumber('compra')->name('compras.restore');
    Route::resource('compras', CompraController::class)
        ->where(['compra' => '[0-9]+']);

    // Kardex y ajustes manuales (SSR). Papelera: ver=eliminados.
    Route::post('/inventario/{movimiento}/restaurar', [InventarioController::class, 'restore'])
        ->whereNumber('movimiento')->name('inventario.restore');
    Route::resource('inventario', InventarioController::class)
        ->parameters(['inventario' => 'movimiento'])
        ->where(['movimiento' => '[0-9]+']);

    // Vehículos de reparto (SSR). Papelera: ver=eliminados.
    Route::post('/vehiculos/{vehiculo}/restaurar', [VehiculoController::class, 'restore'])
        ->whereNumber('vehiculo')->name('vehiculos.restore');
    Route::resource('vehiculos', VehiculoController::class)
        ->where(['vehiculo' => '[0-9]+']);

    // Pedidos (SSR). Papelera: ver=eliminados. El estado solo cambia con estas acciones o al iniciar su ruta.
    foreach (['preparar', 'regresar', 'entregar', 'cancelar'] as $accion) {
        Route::post("/pedidos/{pedido}/$accion", [PedidoController::class, $accion])->whereNumber('pedido')->name("pedidos.$accion");
    }
    Route::post('/pedidos/{pedido}/no-recibido', [PedidoController::class, 'noRecibido'])->whereNumber('pedido')->name('pedidos.no-recibido');
    Route::post('/pedidos/{pedido}/restaurar', [PedidoController::class, 'restore'])
        ->whereNumber('pedido')->name('pedidos.restore');
    Route::resource('pedidos', PedidoController::class)
        ->where(['pedido' => '[0-9]+']);

    // Rutas de reparto (SSR). Papelera: ver=eliminados. Estado: iniciar y cancelar;
    // se finaliza sola cuando se marcan todas sus entregas.
    foreach (['iniciar', 'cancelar'] as $accion) {
        Route::post("/rutas/{ruta}/$accion", [RutaController::class, $accion])->whereNumber('ruta')->name("rutas.$accion");
    }
    Route::get('/rutas/disponibilidad', [RutaController::class, 'disponibilidad'])->name('rutas.disponibilidad');
    Route::post('/rutas/{ruta}/restaurar', [RutaController::class, 'restore'])
        ->whereNumber('ruta')->name('rutas.restore');
    Route::resource('rutas', RutaController::class)
        ->where(['ruta' => '[0-9]+']);

    // Empleados y cuentas de acceso (SSR): solo el rol Administrador.
    Route::post('/empleados/{empleado}/restaurar', [EmpleadoController::class, 'restore'])
        ->whereNumber('empleado')->name('empleados.restore');
    // La misma persona también como cliente (con sus datos y teléfonos).
    Route::post('/empleados/{empleado}/cliente', [EmpleadoController::class, 'hacerCliente'])
        ->whereNumber('empleado')->name('empleados.cliente');
    Route::resource('empleados', EmpleadoController::class)
        ->where(['empleado' => '[0-9]+']);
});
