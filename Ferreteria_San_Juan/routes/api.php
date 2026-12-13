<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CaiController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\CompraController;
use App\Http\Controllers\Api\CotizacionController;
use App\Http\Controllers\Api\DireccionController;
use App\Http\Controllers\Api\EmpleadoController;
use App\Http\Controllers\Api\InventarioController;
use App\Http\Controllers\Api\MarcaController;
use App\Http\Controllers\Api\MetodoPagoController;
use App\Http\Controllers\Api\PanelController;
use App\Http\Controllers\Api\PedidoController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\ProveedorController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\RutaController;
use App\Http\Controllers\Api\UnidadMedidaController;
use App\Http\Controllers\Api\VehiculoController;
use App\Http\Controllers\Api\VentaController;
use App\Http\Controllers\BuscadorController;
use App\Http\Controllers\ProductoImagenController;
use Illuminate\Support\Facades\Route;

// Laravel agrega el prefijo /api automáticamente a este archivo.

// Login público, limitado a 6 intentos por minuto.
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:6,1')
    ->name('api.login');

// Rutas protegidas: requieren token Bearer de Sanctum y un rol con permiso (config/permisos.php).
Route::middleware(['auth:sanctum', 'acceso', 'permiso', 'throttle:60,1'])->group(function () {
    // Resumen del día para el panel de inicio.
    Route::get('/panel', PanelController::class)->name('api.panel');

    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    // Buscadores de los formularios: {data: [{id, texto, detalle, datos}]}.
    foreach (['clientes', 'productos', 'catalogo', 'proveedores', 'direcciones', 'marcas'] as $tipo) {
        Route::get("/buscar/$tipo", [BuscadorController::class, $tipo])->name("api.buscar.$tipo");
    }

    // Productos. La papelera se consulta con GET /productos?ver=eliminados.
    Route::get('/productos', [ProductoController::class, 'index'])->name('api.productos.index');
    Route::get('/productos/siguiente-codigo', [ProductoController::class, 'siguienteCodigo'])->name('api.productos.siguiente-codigo');
    Route::post('/productos', [ProductoController::class, 'store'])->name('api.productos.store');
    Route::get('/productos/{producto}', [ProductoController::class, 'show'])->whereNumber('producto')->name('api.productos.show');
    Route::put('/productos/{producto}', [ProductoController::class, 'update'])->whereNumber('producto')->name('api.productos.update');
    Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])->whereNumber('producto')->name('api.productos.destroy');
    // Foto: se envía en «imagen» (multipart). Para editar con foto use POST con _method=PUT.
    Route::get('/productos/{producto}/imagen', ProductoImagenController::class)->whereNumber('producto')->name('api.productos.imagen');
    Route::post('/productos/{producto}/restaurar', [ProductoController::class, 'restore'])->whereNumber('producto')->name('api.productos.restore');

    // Marcas de productos. Papelera: GET /marcas?ver=eliminados.
    Route::get('/marcas', [MarcaController::class, 'index'])->name('api.marcas.index');
    Route::post('/marcas', [MarcaController::class, 'store'])->name('api.marcas.store');
    Route::get('/marcas/{marca}', [MarcaController::class, 'show'])->whereNumber('marca')->name('api.marcas.show');
    Route::put('/marcas/{marca}', [MarcaController::class, 'update'])->whereNumber('marca')->name('api.marcas.update');
    Route::delete('/marcas/{marca}', [MarcaController::class, 'destroy'])->whereNumber('marca')->name('api.marcas.destroy');
    Route::post('/marcas/{marca}/restaurar', [MarcaController::class, 'restore'])->whereNumber('marca')->name('api.marcas.restore');

    // Categorías de productos. Papelera: GET /categorias?ver=eliminados.
    Route::get('/categorias', [CategoriaController::class, 'index'])->name('api.categorias.index');
    Route::post('/categorias', [CategoriaController::class, 'store'])->name('api.categorias.store');
    Route::get('/categorias/{categoria}', [CategoriaController::class, 'show'])->whereNumber('categoria')->name('api.categorias.show');
    Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])->whereNumber('categoria')->name('api.categorias.update');
    Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy'])->whereNumber('categoria')->name('api.categorias.destroy');
    Route::post('/categorias/{categoria}/restaurar', [CategoriaController::class, 'restore'])->whereNumber('categoria')->name('api.categorias.restore');

    // Unidades de medida y métodos de pago (solo administrador). Papelera: ?ver=eliminados.
    Route::get('/unidades', [UnidadMedidaController::class, 'index'])->name('api.unidades.index');
    Route::post('/unidades', [UnidadMedidaController::class, 'store'])->name('api.unidades.store');
    Route::get('/unidades/{unidad}', [UnidadMedidaController::class, 'show'])->whereNumber('unidad')->name('api.unidades.show');
    Route::put('/unidades/{unidad}', [UnidadMedidaController::class, 'update'])->whereNumber('unidad')->name('api.unidades.update');
    Route::delete('/unidades/{unidad}', [UnidadMedidaController::class, 'destroy'])->whereNumber('unidad')->name('api.unidades.destroy');
    Route::post('/unidades/{unidad}/restaurar', [UnidadMedidaController::class, 'restore'])->whereNumber('unidad')->name('api.unidades.restore');

    Route::get('/metodos-pago', [MetodoPagoController::class, 'index'])->name('api.metodos-pago.index');
    Route::post('/metodos-pago', [MetodoPagoController::class, 'store'])->name('api.metodos-pago.store');
    Route::get('/metodos-pago/{metodo}', [MetodoPagoController::class, 'show'])->whereNumber('metodo')->name('api.metodos-pago.show');
    Route::put('/metodos-pago/{metodo}', [MetodoPagoController::class, 'update'])->whereNumber('metodo')->name('api.metodos-pago.update');
    Route::delete('/metodos-pago/{metodo}', [MetodoPagoController::class, 'destroy'])->whereNumber('metodo')->name('api.metodos-pago.destroy');
    Route::post('/metodos-pago/{metodo}/restaurar', [MetodoPagoController::class, 'restore'])->whereNumber('metodo')->name('api.metodos-pago.restore');

    // Reportes (solo administrador): ?desde=AAAA-MM-DD&hasta=AAAA-MM-DD.
    Route::get('/reportes', ReporteController::class)->name('api.reportes.index');

    // Clientes. Papelera: GET /clientes?ver=eliminados.
    Route::get('/clientes', [ClienteController::class, 'index'])->name('api.clientes.index');
    Route::post('/clientes', [ClienteController::class, 'store'])->name('api.clientes.store');
    Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])->whereNumber('cliente')->name('api.clientes.show');
    Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->whereNumber('cliente')->name('api.clientes.update');
    Route::delete('/clientes/{cliente}', [ClienteController::class, 'destroy'])->whereNumber('cliente')->name('api.clientes.destroy');
    Route::post('/clientes/{cliente}/restaurar', [ClienteController::class, 'restore'])->whereNumber('cliente')->name('api.clientes.restore');

    // Direcciones de entrega de clientes. Papelera: GET /direcciones?ver=eliminados.
    Route::get('/direcciones', [DireccionController::class, 'index'])->name('api.direcciones.index');
    Route::post('/direcciones', [DireccionController::class, 'store'])->name('api.direcciones.store');
    Route::get('/direcciones/{direccion}', [DireccionController::class, 'show'])->whereNumber('direccion')->name('api.direcciones.show');
    Route::put('/direcciones/{direccion}', [DireccionController::class, 'update'])->whereNumber('direccion')->name('api.direcciones.update');
    Route::delete('/direcciones/{direccion}', [DireccionController::class, 'destroy'])->whereNumber('direccion')->name('api.direcciones.destroy');
    Route::post('/direcciones/{direccion}/restaurar', [DireccionController::class, 'restore'])->whereNumber('direccion')->name('api.direcciones.restore');

    // Cotizaciones. Papelera: GET /cotizaciones?ver=eliminados.
    Route::get('/cotizaciones', [CotizacionController::class, 'index'])->name('api.cotizaciones.index');
    Route::post('/cotizaciones', [CotizacionController::class, 'store'])->name('api.cotizaciones.store');
    Route::get('/cotizaciones/{cotizacion}', [CotizacionController::class, 'show'])->whereNumber('cotizacion')->name('api.cotizaciones.show');
    Route::put('/cotizaciones/{cotizacion}', [CotizacionController::class, 'update'])->whereNumber('cotizacion')->name('api.cotizaciones.update');
    Route::delete('/cotizaciones/{cotizacion}', [CotizacionController::class, 'destroy'])->whereNumber('cotizacion')->name('api.cotizaciones.destroy');
    Route::get('/cotizaciones/{cotizacion}/imprimir', [CotizacionController::class, 'imprimir'])->whereNumber('cotizacion')->name('api.cotizaciones.imprimir');
    Route::get('/cotizaciones/{cotizacion}/pdf', [CotizacionController::class, 'pdf'])->whereNumber('cotizacion')->name('api.cotizaciones.pdf');
    Route::post('/cotizaciones/{cotizacion}/restaurar', [CotizacionController::class, 'restore'])->whereNumber('cotizacion')->name('api.cotizaciones.restore');

    // Ventas. Papelera: GET /ventas?ver=eliminados.
    Route::get('/ventas', [VentaController::class, 'index'])->name('api.ventas.index');
    Route::post('/ventas', [VentaController::class, 'store'])->name('api.ventas.store');
    Route::get('/ventas/{venta}', [VentaController::class, 'show'])->whereNumber('venta')->name('api.ventas.show');
    Route::get('/ventas/{venta}/factura', [VentaController::class, 'factura'])->whereNumber('venta')->name('api.ventas.factura');
    Route::put('/ventas/{venta}', [VentaController::class, 'update'])->whereNumber('venta')->name('api.ventas.update');
    Route::get('/ventas/{venta}/factura/pdf', [VentaController::class, 'facturaPdf'])->whereNumber('venta')->name('api.ventas.factura-pdf');
    Route::post('/ventas/{venta}/anular', [VentaController::class, 'anular'])->whereNumber('venta')->name('api.ventas.anular');
    Route::delete('/ventas/{venta}', [VentaController::class, 'destroy'])->whereNumber('venta')->name('api.ventas.destroy');
    Route::post('/ventas/{venta}/restaurar', [VentaController::class, 'restore'])->whereNumber('venta')->name('api.ventas.restore');

    // CAI. Papelera: GET /cai?ver=eliminados.
    Route::get('/cai', [CaiController::class, 'index'])->name('api.cai.index');
    Route::post('/cai', [CaiController::class, 'store'])->name('api.cai.store');
    Route::get('/cai/{cai}', [CaiController::class, 'show'])->whereNumber('cai')->name('api.cai.show');
    Route::put('/cai/{cai}', [CaiController::class, 'update'])->whereNumber('cai')->name('api.cai.update');
    Route::post('/cai/{cai}/activar', [CaiController::class, 'activar'])->whereNumber('cai')->name('api.cai.activar');
    Route::delete('/cai/{cai}', [CaiController::class, 'destroy'])->whereNumber('cai')->name('api.cai.destroy');
    Route::post('/cai/{cai}/restaurar', [CaiController::class, 'restore'])->whereNumber('cai')->name('api.cai.restore');

    // Proveedores. Papelera: GET /proveedores?ver=eliminados.
    Route::get('/proveedores', [ProveedorController::class, 'index'])->name('api.proveedores.index');
    Route::post('/proveedores', [ProveedorController::class, 'store'])->name('api.proveedores.store');
    Route::get('/proveedores/{proveedor}', [ProveedorController::class, 'show'])->whereNumber('proveedor')->name('api.proveedores.show');
    Route::put('/proveedores/{proveedor}', [ProveedorController::class, 'update'])->whereNumber('proveedor')->name('api.proveedores.update');
    Route::delete('/proveedores/{proveedor}', [ProveedorController::class, 'destroy'])->whereNumber('proveedor')->name('api.proveedores.destroy');
    Route::post('/proveedores/{proveedor}/restaurar', [ProveedorController::class, 'restore'])->whereNumber('proveedor')->name('api.proveedores.restore');

    // Compras. Papelera: GET /compras?ver=eliminados.
    Route::get('/compras', [CompraController::class, 'index'])->name('api.compras.index');
    Route::post('/compras', [CompraController::class, 'store'])->name('api.compras.store');
    Route::get('/compras/{compra}', [CompraController::class, 'show'])->whereNumber('compra')->name('api.compras.show');
    Route::put('/compras/{compra}', [CompraController::class, 'update'])->whereNumber('compra')->name('api.compras.update');
    Route::delete('/compras/{compra}', [CompraController::class, 'destroy'])->whereNumber('compra')->name('api.compras.destroy');
    Route::post('/compras/{compra}/restaurar', [CompraController::class, 'restore'])->whereNumber('compra')->name('api.compras.restore');

    // Kardex y ajustes manuales. Papelera: GET /inventario?ver=eliminados.
    Route::get('/inventario', [InventarioController::class, 'index'])->name('api.inventario.index');
    Route::post('/inventario', [InventarioController::class, 'store'])->name('api.inventario.store');
    Route::get('/inventario/{movimiento}', [InventarioController::class, 'show'])->whereNumber('movimiento')->name('api.inventario.show');
    Route::put('/inventario/{movimiento}', [InventarioController::class, 'update'])->whereNumber('movimiento')->name('api.inventario.update');
    Route::delete('/inventario/{movimiento}', [InventarioController::class, 'destroy'])->whereNumber('movimiento')->name('api.inventario.destroy');
    Route::post('/inventario/{movimiento}/restaurar', [InventarioController::class, 'restore'])->whereNumber('movimiento')->name('api.inventario.restore');

    // Vehículos de reparto. Papelera: GET /vehiculos?ver=eliminados.
    Route::get('/vehiculos', [VehiculoController::class, 'index'])->name('api.vehiculos.index');
    Route::get('/vehiculos/catalogos', [VehiculoController::class, 'catalogos'])->name('api.vehiculos.catalogos');
    Route::post('/vehiculos', [VehiculoController::class, 'store'])->name('api.vehiculos.store');
    Route::get('/vehiculos/{vehiculo}', [VehiculoController::class, 'show'])->whereNumber('vehiculo')->name('api.vehiculos.show');
    Route::put('/vehiculos/{vehiculo}', [VehiculoController::class, 'update'])->whereNumber('vehiculo')->name('api.vehiculos.update');
    Route::delete('/vehiculos/{vehiculo}', [VehiculoController::class, 'destroy'])->whereNumber('vehiculo')->name('api.vehiculos.destroy');
    Route::post('/vehiculos/{vehiculo}/restaurar', [VehiculoController::class, 'restore'])->whereNumber('vehiculo')->name('api.vehiculos.restore');

    // Pedidos. Papelera: GET /pedidos?ver=eliminados. El estado solo cambia con estas acciones o al iniciar su ruta.
    Route::get('/pedidos', [PedidoController::class, 'index'])->name('api.pedidos.index');
    Route::get('/pedidos/catalogos', [PedidoController::class, 'catalogos'])->name('api.pedidos.catalogos');
    Route::post('/pedidos', [PedidoController::class, 'store'])->name('api.pedidos.store');
    Route::get('/pedidos/{pedido}', [PedidoController::class, 'show'])->whereNumber('pedido')->name('api.pedidos.show');
    Route::put('/pedidos/{pedido}', [PedidoController::class, 'update'])->whereNumber('pedido')->name('api.pedidos.update');
    Route::delete('/pedidos/{pedido}', [PedidoController::class, 'destroy'])->whereNumber('pedido')->name('api.pedidos.destroy');
    Route::post('/pedidos/{pedido}/restaurar', [PedidoController::class, 'restore'])->whereNumber('pedido')->name('api.pedidos.restore');
    Route::put('/pedidos/{pedido}/ruta', [PedidoController::class, 'asignarRuta'])->whereNumber('pedido')->name('api.pedidos.ruta');
    Route::post('/pedidos/{pedido}/ruta-nueva', [PedidoController::class, 'rutaNueva'])->whereNumber('pedido')->name('api.pedidos.ruta-nueva');
    foreach (['preparar', 'regresar', 'entregar', 'cancelar'] as $accion) {
        Route::post("/pedidos/{pedido}/$accion", [PedidoController::class, $accion])->whereNumber('pedido')->name("api.pedidos.$accion");
    }
    Route::post('/pedidos/{pedido}/no-recibido', [PedidoController::class, 'noRecibido'])->whereNumber('pedido')->name('api.pedidos.no-recibido');

    // Rutas de reparto. Papelera: GET /rutas?ver=eliminados. Estado: iniciar, finalizar y cancelar;
    // pasa sola a «De regreso» cuando se marcan todas sus entregas.
    Route::get('/rutas', [RutaController::class, 'index'])->name('api.rutas.index');
    Route::get('/rutas/catalogos', [RutaController::class, 'catalogos'])->name('api.rutas.catalogos');
    Route::post('/rutas', [RutaController::class, 'store'])->name('api.rutas.store');
    Route::get('/rutas/{ruta}', [RutaController::class, 'show'])->whereNumber('ruta')->name('api.rutas.show');
    Route::put('/rutas/{ruta}', [RutaController::class, 'update'])->whereNumber('ruta')->name('api.rutas.update');
    Route::delete('/rutas/{ruta}', [RutaController::class, 'destroy'])->whereNumber('ruta')->name('api.rutas.destroy');
    Route::post('/rutas/{ruta}/restaurar', [RutaController::class, 'restore'])->whereNumber('ruta')->name('api.rutas.restore');
    foreach (['iniciar', 'finalizar', 'cancelar'] as $accion) {
        Route::post("/rutas/{ruta}/$accion", [RutaController::class, $accion])->whereNumber('ruta')->name("api.rutas.$accion");
    }

    // Empleados y cuentas de acceso: solo el rol Administrador (403 para los demás).
    Route::get('/empleados', [EmpleadoController::class, 'index'])->name('api.empleados.index');
    Route::post('/empleados', [EmpleadoController::class, 'store'])->name('api.empleados.store');
    Route::get('/empleados/{empleado}', [EmpleadoController::class, 'show'])->whereNumber('empleado')->name('api.empleados.show');
    Route::put('/empleados/{empleado}', [EmpleadoController::class, 'update'])->whereNumber('empleado')->name('api.empleados.update');
    Route::delete('/empleados/{empleado}', [EmpleadoController::class, 'destroy'])->whereNumber('empleado')->name('api.empleados.destroy');
    Route::post('/empleados/{empleado}/restaurar', [EmpleadoController::class, 'restore'])->whereNumber('empleado')->name('api.empleados.restore');
});
