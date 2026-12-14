# Ferretería San Juan Bautista

Proyecto final de Programación Web (ISC-305). Aplicación Laravel con pantallas Blade (SSR) y API protegida con Sanctum.

## Requisitos

- PHP 8.3 o superior (probado con PHP 8.5) y Composer
- Node.js y npm (para compilar Tailwind con Vite)
- MySQL (configuración actual de `.env`); las pruebas usan SQLite en memoria
- Los PDF usan `barryvdh/laravel-dompdf` (se instala con `composer install`; configuración en `config/dompdf.php`)

## Puesta en marcha

```bash
composer install
cp .env.example .env        # solo la primera vez
php artisan key:generate    # solo la primera vez
php artisan migrate
npm install
npm run build               # o: npm run dev
php artisan serve
```

No hay registro público. El primer administrador se crea con el seeder, usando los valores `ADMIN_*` de `.env` (ver `.env.example`):

```bash
php artisan migrate --seed          # base nueva
php artisan migrate:fresh --seed    # reconstruir: BORRA todos los datos locales
```

`AdministradorInicialSeeder` crea Persona → Empleado → Usuario con rol y cargo «Administrador»; `CatalogosAccesoSeeder` carga cargos y roles. `CatalogosSeeder` carga los demás catálogos (9 categorías, unidades, estados, tipos de movimiento, métodos de pago, marcas y modelos de vehículo). Todos son idempotentes: `php artisan db:seed --class=CatalogosSeeder` no duplica registros.

`php artisan db:seed` deja la ferretería lista para trabajar, **sin cotizaciones, ventas, rutas ni pedidos**:

- `EmpleadosSeeder` y `CuentasPruebaSeeder`: empleados de cada cargo y las cuentas de prueba de cajero y bodeguero.
- `ProductosSeeder`: 76 productos en las 9 categorías, con sus marcas (uno descontinuado).
- `ClientesSeeder` y `DireccionesClientesSeeder`: 10 clientes (7 naturales y 3 jurídicos) con direcciones y teléfonos ficticios.
- `InventarioInicialSeeder`: existencia inicial de cada producto, con su movimiento en el kardex.
- `CaiSeeder`: un CAI de prueba ficticio para poder facturar.
- `ProveedoresSeeder` y `ComprasSeeder`: 9 proveedores con sus categorías y 10 compras.
- `AjustesInventarioSeeder`: 9 ajustes de inventario; algunos productos quedan con existencia baja.
- `VehiculosSeeder`: 5 vehículos de reparto con placas ficticias.

Las operaciones de prueba (10 cotizaciones, 10 ventas, rutas y pedidos en todos sus estados) están en `OperacionesPruebaSeeder`, que se ejecuta aparte solo si hacen falta: `php artisan db:seed --class=OperacionesPruebaSeeder`. Los seeders se niegan a ejecutarse en producción.

## Base ISC305

Preparada el 2026-12-12 con la skill `isc305` (`.claude/skills/isc305`).

| Elemento | Estado |
|---|---|
| Laravel | 13.46, PHP ^8.3, MySQL (`ferreteria_San_Juan`) |
| `app/Models/ModelBase.php` | Modelo abstracto con `SoftDeletes` y auditoría automática (`created_by`, `updated_by`, `deleted_by`) a partir de `Auth::id()`. Prohíbe el borrado físico. |
| Sanctum | `laravel/sanctum` 4.x, `HasApiTokens` en `User`, tabla `personal_access_tokens` |
| API (`routes/api.php`, prefijo `/api`) | `POST /login` público (6/min), `GET /me` y `POST /logout` con `auth:sanctum` + `throttle:60,1`. Tokens personales de 2 horas; logout revoca solo el token actual. La API responde siempre JSON (401, 422, 429). |
| Web (`routes/web.php`) | `GET/POST /login` (invitados, 6/min), `/` panel privado y `POST /logout` con `auth`. Sesión regenerada al entrar; invalidada y CSRF regenerado al salir. |
| Postman | `docs/postman/coleccion.json` (v2.1, variables `base_url` y `token` vacío) |
| Acceso (personal) | `cargos`, `roles`, `personas`, `empleados` y `users` (con `empleado_id` 1:1 y `rol_id` N:1). Administrador inicial vía `App\Services\InicializacionSistema` |
| Esquema completo | Las 43 tablas del diseño `Ferreteria_San_Juan_Bautista_final_final.dbml` (migraciones `2026_12_12_2000NN_*`), con claves foráneas `restrictOnDelete`, unique de cardinalidad y CHECK en MySQL/MariaDB: teléfono y cliente pertenecen a persona **o** empresa; movimiento con un solo origen y cantidad positiva; rango de CAI válido. Modelos y CRUD se agregan por módulo. |
| Pruebas | `tests/Feature/ApiAuthTest.php`, `WebAuthTest.php`, `ModelBaseTest.php`, `InicializacionSistemaTest.php`, `Productos/*`, `Clientes/*`, `Cotizaciones/*`, `Ventas/*`, `Cai/*`, `Proveedores/*`, `Compras/*`, `Inventario/*`, `Empleados/*`, `Direcciones/*`, `Vehiculos/*`, `Rutas/*`, `Pedidos/*`, `PanelTest.php`, `PermisosTest.php` — base SQLite en memoria |

### Reglas para nuevas entidades

- Cada modelo de negocio extiende `ModelBase` (nunca `User`).
- Su migración `create` incluye, después de los campos de negocio:

  ```php
  $table->integer('created_by');
  $table->integer('deleted_by')->nullable();
  $table->integer('updated_by')->nullable();
  $table->timestamps();
  $table->softDeletes();
  ```

- Los campos de auditoría no van en `$fillable` ni se reciben del cliente.
- Los campos guardan el creador y los últimos responsables; no son un historial completo.
- Toda funcionalidad tiene pantalla SSR y endpoint API protegido, y se documenta en Postman.

### Acceso

Además de la sesión o el token, cada ruta comprueba el rol del usuario (ver «Permisos por rol»).

## Permisos por rol

La lista está en un solo archivo, `config/permisos.php`, y vale igual para la web y la API. Usa los nombres de ruta: `ventas.*` es todo el módulo y `ventas.anular` una acción.

| Módulo | Administrador | Cajero/Vendedor | Bodeguero | Repartidor |
|---|---|---|---|---|
| Empleados y CAI | Todo | — | — | — |
| Ventas | Todo | Ver, crear y descargar factura | — | — |
| Cotizaciones | Todo | Ver, crear, editar e imprimir (no elimina) | — | — |
| Clientes y direcciones | Todo | Ver, crear y editar (no elimina clientes) | Ver | — |
| Pedidos | Todo | Ver, crear, editar y cancelar (no elimina) | Ver, preparar, regresar y asignar o crear ruta | Ver los de sus rutas, entregar y devolver |
| Productos | Todo | Ver | Ver | — |
| Compras y kardex | Todo | — | Ver y registrar compras y ajustes (no edita ni elimina) | — |
| Proveedores | Todo | — | — (solo los busca al registrar una compra) | — |
| Rutas | Todo | Ver | Todo menos eliminar y restaurar | Ver solo las rutas en las que va |
| Vehículos | Todo | Ver | Ver | — |

- **Papelera:** eliminar y restaurar quedan para el Administrador, salvo las direcciones de clientes (Cajero). Un pedido o una ruta se cancela, con su motivo, en vez de eliminarse.
- El middleware `permiso` (`PermisoPorRol`) responde 403 si el rol no puede usar la ruta. Lo que no está en la lista queda prohibido: al crear un módulo hay que agregarlo.
- El menú, los botones y el panel ocultan lo que el rol no puede usar, con `@can('usar', 'ventas.anular')`. Ocultar es solo comodidad; quien protege es el middleware.
- **Repartidor:** un *global scope* en `Ruta` y `Pedido` (`booted()`) filtra solas las consultas: el usuario con rol Repartidor solo ve las rutas en las que va (como conductor o repartidor) y los pedidos de esas rutas, en la web y en la API.
- **Rol según el cargo** (`roles_por_cargo` en `config/permisos.php`): Administrador → Administrador; Cajero o Vendedor → Cajero/Vendedor; Bodeguero → Bodeguero; Conductor o Repartidor → Repartidor. Otro cargo no puede tener cuenta. `StoreEmpleadoRequest` lo comprueba.
- **Cuentas de prueba:** `CuentasPruebaSeeder` crea `laura@ferreteria.test` y `oscar@ferreteria.test` (Cajero/Vendedor), `julio@ferreteria.test` (Bodeguero) y `kevin@ferreteria.test` (Repartidor), con la contraseña de `CUENTAS_PRUEBA_PASSWORD` en `.env`. Si está vacía, no las crea.

## Buscador de los formularios

Las listas largas de los formularios (clientes, productos y proveedores en ventas, cotizaciones, compras, pedidos y ajustes; y los filtros de compras y kardex) se cambiaron por **campos de búsqueda**: se escribe el código, nombre o documento y el servidor devuelve hasta 10 coincidencias.

| Capa | Archivo |
|---|---|
| Consulta | `app/Queries/BuscadorQuery.php` (búsqueda por palabras, sin comodines de LIKE) |
| Validación | `app/Http/Requests/BuscarRequest.php` |
| Controlador | `app/Http/Controllers/BuscadorController.php` (el mismo para web y API) |
| Vista / JS | componente `<x-buscador>` y `resources/js/buscador.js` (teclado: flechas, Enter, Escape) |

- **Rutas** web y API: `GET /buscar/{clientes|productos|proveedores}?q=`, `GET /buscar/direcciones?cliente_id=` y `GET /buscar/catalogo?q=&categoria_id=&page=` (tarjetas del punto de venta); en la API, bajo `/api/buscar/...`.
- **Permisos**: Cajero/Vendedor busca clientes, productos y direcciones; Bodeguero, productos y proveedores.
- El formulario sigue enviando el id en un campo oculto, así que la validación del servidor no cambió. Al volver con errores, lo ya elegido se muestra de nuevo.
- En el pedido, al elegir el cliente se cargan sus direcciones; el botón «Nueva dirección» la registra sin salir (`POST /direcciones` con respuesta JSON).

## Diseño de las pantallas

Azul marino y naranja del logo (`#0b2545` y `#f7770f`), definido con la skill `ui-ux-pro-max`. Blade y Tailwind, sin librerías de componentes. El azul marino da la estructura (menú, encabezados de tabla, pestañas, banda de bienvenida) y el naranja la acción (botón principal en degradado, pestaña activa, barra bajo cada título); el blanco queda para tarjetas y campos, sobre un fondo azulado con retícula de puntos. Los botones usan un naranja más oscuro (`#c2410c`) para que el texto blanco tenga buen contraste.

| Pieza | Archivo |
|---|---|
| Colores, tipografía y clases comunes | `resources/css/app.css` (`btn`, `btn-primario`, `btn-secundario`, `btn-peligro`, `btn-exito`, `titulo`, `tarjeta`, `tarjeta-marca`, `cifra`, `pestanas`, `pestana`, `etiqueta`, `campo`, `campo-error`, `tabla`, `tabla-accion`, `enlace`, `aviso-exito`, `aviso-error`, `aviso-atencion`, `insignia`, `placa`) |
| Módulos y pestañas | `app/Support/Modulos.php`. El menú lateral (`layouts/_menu`) muestra solo los módulos, numerados como en el planteamiento: 1 Productos, 2 Clientes, 3 Cotizaciones, 4 Ventas (POS), 5 Pedidos a domicilio, 6 Compras y 7 Empleados. Cada módulo agrupa sus catálogos y paneles como pestañas arriba de la página (`layouts/_pestanas`): Productos · Kardex; Clientes · Direcciones; Ventas · CAI; Pedidos · Rutas · Vehículos; Compras · Proveedores. Solo aparecen las pestañas que el rol puede usar. Un panel nuevo se agrega en `Modulos::LISTA` |
| Menú lateral (desplegable en celular) | `resources/views/layouts/{app,_menu,_cuenta}.blade.php` |
| Iconos | `<x-icono nombre="camion" />` (`resources/views/components/icono.blade.php`, Heroicons) |
| Nombre del negocio | `config('ferreteria.nombre')` |
| Logo | `public/img/logo.webp` (login y pestaña del navegador); `<x-emblema />` recorta el hexágono para el menú (`resources/views/components/emblema.blade.php`) |
| Montos y cantidades | Campos de texto con teclado numérico, sin flechas (`data-numero`, `data-positivo`; `resources/js/numeros.js`): solo aceptan números con hasta 2 decimales y avisan al salir si el valor no es válido o no es mayor a 0. El servidor valida igual |

- Las fuentes Fira Sans y Fira Code vienen de npm (`@fontsource`): tras actualizar el proyecto ejecute `npm install` y `npm run build`.
- Los formularios marcan un campo con error mediante `aria-invalid="true"`; la clase `campo` le pone el borde rojo.
- Todos los módulos usan estas clases. En celular, las líneas de venta, compra y cotización se apilan para ver cantidad y total sin desplazarse de lado.
- **Idioma:** los mensajes de validación, la paginación y los errores están en español (`lang/es` y `lang/es.json`); el idioma se fija en `config/app.php`.
- **Quién registró y editó:** los detalles muestran «13/12/2026 08:30 por Ana López (ana)» con `registradoPor()` y `editadoPor()` de `ModelBase` (`User::etiqueta()`), en lugar del número de usuario.
- **Hora:** el sistema usa la de Honduras (`America/Tegucigalpa`, en `config/app.php`). Los registros creados antes de este cambio conservan su hora en UTC (6 horas más).

## Panel de inicio

Resumen del día en `/` y en `GET /api/panel`. Ambos usan `app/Queries/PanelQuery.php`; es solo lectura y no tiene tabla propia.

- **Ventas** de hoy y del mes: solo las pagadas, con ISV y sin costos de envío.
- **Próximas entregas:** pedidos sin entregar ni cancelar, primero los de fecha estimada más cercana; marca los atrasados.
- **Rutas de hoy:** las que están en curso y las programadas para hoy o antes sin iniciar, con los pedidos que les faltan.
- **Poca existencia:** productos en o bajo su mínimo.
- **Aviso del CAI** si no hay uno vigente, si quedan 50 correlativos o menos, o si vence en 30 días o menos.

Cada lista muestra hasta 5 registros y enlaza al módulo, donde están la búsqueda, los filtros y la paginación.

## Módulo Productos

CRUD completo sobre la migración `2026_12_12_200022_create_productos_table.php`.

| Capa | Archivo |
|---|---|
| Modelos | `Producto` (belongsTo Categoria, Marca 0..1, UnidadMedida, EstadoProducto) y los catálogos `Categoria`, `Marca`, `UnidadMedida`, `EstadoProducto` (hasMany productos) |
| Validación | `app/Http/Requests/Producto/{Index,Store,Update}ProductoRequest.php` |
| Listado | `app/Queries/ProductoQuery.php` (búsqueda, filtros, paginación; compartido web/API) |
| Escrituras | `app/Services/ProductoService.php` (transacciones, borrado suave y restauración) |
| Web (SSR) | `Web/ProductoController`, vistas `resources/views/productos/*`, `resources/js/listado-dinamico.js` |
| API | `Api/ProductoController`, `ProductoResource` |

- **Búsqueda al escribir** (300 ms) en código, nombre, modelo y marca; **filtros** por categoría, estado, existencia bajo el mínimo y papelera; paginación de 15 (en la API, `per_page` admite 10/15/25/50) que conserva los criterios. Sin JavaScript funciona como formulario GET normal.
- **Rutas web** (`auth`): `/productos`, `/productos/create`, `/productos/{id}`, `/productos/{id}/edit`, `POST /productos/{id}/restaurar`.
- **Rutas API** (`auth:sanctum`, 60/min): `GET|POST /api/productos`, `GET|PUT|DELETE /api/productos/{id}`, `POST /api/productos/{id}/restaurar`. Papelera: `GET /api/productos?ver=eliminados`.
- **Código sugerido por categoría**: cada categoría tiene un `prefijo` (Herramientas eléctricas → HE, Fontanería → FO…; si no se escribe, se toma de las 2 primeras letras del nombre). Al elegir la categoría en «Nuevo producto» se propone el siguiente código libre con 4 dígitos, `HE-0005` (`Categoria::siguienteCodigo()`, `resources/js/producto-form.js`, `GET /productos/siguiente-codigo?categoria_id=`). Se puede cambiar; si se deja vacío, el servidor asigna el siguiente al guardar.
- `existencia` no se edita en el CRUD: inicia en 0 y cambiará con compras, ventas y ajustes (kardex). `codigo` es único incluso frente a productos en la papelera (restaure en vez de duplicar).
- Un producto solo puede referenciar catálogos activos, y no se restaura si alguno de ellos está eliminado.
- **Foto** (opcional, columna `imagen`): JPG, PNG o WebP de hasta 2 MB. Se guarda en el disco privado `storage/app/private/productos` (no hace falta `php artisan storage:link`) y se muestra con `GET /productos/{id}/imagen` (en la API, `/api/productos/{id}/imagen`), así que solo la ven usuarios con sesión o token. El recurso trae `imagen_url`. Al cambiarla o marcar «Quitar la foto» se borra el archivo anterior. Por la API se envía como form-data; para editar con foto use `POST` con `_method=PUT`.

## Módulo Proveedores

CRUD sobre la migración `proveedores`, junto con `empresas`, `telefonos` y la pivote `categoria_proveedor`. Cardinalidades: Proveedor → Empresa exactamente 1 (1:1, `unique`); Empresa 1 → Teléfonos 0..N; Proveedor N:M Categoría a través de `categoria_proveedor` (mínimo una por proveedor, `unique(proveedor_id, categoria_id)`). La pivote es simple, sin auditoría propia: quién cambió las categorías queda en `updated_by` del proveedor.

| Capa | Archivo |
|---|---|
| Modelos | `Proveedor` (`categorias()` belongsToMany), `Telefono`; inversa `Categoria::proveedores()` |
| Validación | `app/Http/Requests/Proveedor/{Index,Store,Update}ProveedorRequest.php`; correo con `app/Rules/CorreoDisponible.php` |
| Listado | `app/Queries/ProveedorQuery.php` |
| Escrituras | `app/Services/ProveedorService.php` |
| Web / API | `Web/ProveedorController`, vistas `resources/views/proveedores/*`; `Api/ProveedorController`, `ProveedorResource` |

- **Empresa compartida**: si el RTN ya es de un cliente jurídico, el aviso lo dice claro («ya está registrada como CLIENTE») y pide confirmarlo («Sí, es la misma empresa», campo `confirmar_rtn`). Confirmado, la empresa queda como cliente y proveedor a la vez: usa el mismo registro **sin cambiar sus datos** y solo se le agregan los teléfonos nuevos. Los detalles enlazan «también es cliente» / «también es proveedor».
- **Sin datos de otro dueño** (`app/Rules`): un teléfono no puede ser de otra persona o empresa (`TelefonoDisponible`), la razón social no puede repetirse en otra empresa (`RazonSocialDisponible`) y el RTN de una persona no sirve para una empresa (`RtnDisponible`). Lo mismo vale para clientes.
- **Teléfonos**: de 1 a 5 por empresa, de 8 dígitos; al editar se conservan los que siguen, los quitados van a la papelera y se crean los nuevos.
- **Qué surte**: se marcan sus categorías (al menos una). Al registrar una compra, el buscador solo ofrece productos de esas categorías (`GET /buscar/productos?proveedor_id=`) y el servidor rechaza los demás.
- **Persona de contacto**: solo el nombre de quien atiende (opcional), junto al teléfono y correo de la empresa. No se registran personas con DNI para esto.
- Al eliminar un proveedor (papelera) su empresa se conserva, porque puede ser cliente.
- **Búsqueda al escribir** por razón social, RTN, correo, teléfono o persona de contacto; **filtro** por categoría que surte; papelera con «Ver eliminados»; paginación alfabética.
- **Rutas web** (`auth`): `/proveedores` (CRUD) y `POST /proveedores/{id}/restaurar`. **API** (`auth:sanctum`, 60/min): las mismas bajo `/api/proveedores`.

## Módulo Compras

CRUD sobre las migraciones `compras` y `detalle_compra`. Cardinalidades: Compra → Proveedor exactamente 1 (N:1); Compra → Empleado exactamente 1 (quien recibió); Compra 1 → DetalleCompra 1..N; Compra 1 → MovimientoInventario 0..N. `unique(proveedor_id, numero_factura_proveedor)`: una factura del proveedor se registra una sola vez.

| Capa | Archivo |
|---|---|
| Modelos | `Compra`, `DetalleCompra`; relaciones nuevas en `Proveedor` y `MovimientoInventario` |
| Validación | `app/Http/Requests/Compra/{Index,Store,Update}CompraRequest.php` |
| Listado | `app/Queries/CompraQuery.php` (total calculado en la base) |
| Escrituras | `app/Services/CompraService.php`, usa `InventarioService` |
| Web / API | `Web/CompraController`, vistas `resources/views/compras/*`; `Api/CompraController`, `CompraResource` |

- **Factura del proveedor** con el formato de la SAR, `000-001-01-00001234` (`StoreCompraRequest::REGEX_FACTURA`); si se escriben los 16 dígitos seguidos, se guardan con sus guiones. Textos como «HOLA» se rechazan.
- **Registrar** suma la cantidad de cada línea a la existencia del producto («Entrada por compra», con la fecha de la compra). El empleado es el usuario autenticado y el total no se guarda: es la suma de cantidad × costo.
- **Editar** solo cambia la factura del proveedor, la fecha y la observación; el proveedor y las líneas ya movieron el inventario.
- **Eliminar** (papelera) resta la mercadería con un «Ajuste negativo» ligado a la compra; si ya se vendió y no alcanza la existencia, no se elimina. **Restaurar** la vuelve a sumar.
- **Búsqueda al escribir** por n.º de compra, factura, proveedor o producto; **filtros** por proveedor, rango de fechas y papelera; paginación.
- **Rutas web** (`auth`): `/compras` (CRUD), `POST /compras/{id}/restaurar`. **API** (`auth:sanctum`, 60/min): las mismas bajo `/api/compras`.

## Módulo Kardex (inventario)

Sobre la migración `movimientos_inventario`. Cardinalidades: Movimiento → Producto, TipoMovimiento y Empleado exactamente 1; Movimiento → Compra, Venta o Pedido 0..1 (como máximo uno; ninguno = ajuste manual). La existencia del producto siempre es igual a la suma de sus movimientos activos: solo cambia en `InventarioService`.

| Capa | Archivo |
|---|---|
| Modelos | `MovimientoInventario` (`esAjusteManual`, `cantidadConSigno`, `origen`), `TipoMovimiento` (constantes de ajuste) |
| Validación | `app/Http/Requests/Inventario/{IndexMovimiento,StoreAjuste,UpdateAjuste}Request.php` |
| Listado | `app/Queries/MovimientoQuery.php` (saldo por producto calculado en la base) |
| Escrituras | `app/Services/AjusteInventarioService.php` y `InventarioService` (eliminar/restaurar movimientos) |
| Web / API | `Web/InventarioController`, vistas `resources/views/inventario/*`; `Api/InventarioController`, `MovimientoResource` |

- **Consulta**: todos los movimientos, del más reciente al más antiguo. Al filtrar por producto se muestra el **saldo** después de cada movimiento. El detalle de producto enlaza a su kardex.
- **Ajuste por conteo**: se elige el producto y se escribe **cuántos hay realmente** (`existencia_real`). El servidor compara con la existencia del sistema (con el producto bloqueado) y registra la diferencia: si sobra, «Ajuste positivo»; si falta, «Ajuste negativo». Si coincide, no registra nada. El formulario muestra la existencia del sistema y la diferencia mientras se escribe.
- **Motivo** de una lista (`config/ferreteria.php`, `motivos_ajuste`): Conteo físico, Producto dañado, Merma o desperdicio, Robo o extravío, Devolución sin factura, Existencia inicial u Otro; con «Otro» el detalle es obligatorio. La observación queda como «Producto dañado: dos bolsas rotas (sistema 50, contado 48)». Empleado y fecha los pone el servidor.
- **Editar** un ajuste solo cambia el motivo. **Eliminar** (papelera) deshace su efecto en la existencia y falla si la dejaría negativa; **restaurar** lo vuelve a aplicar.
- Los movimientos de compras y ventas solo se consultan: cambian desde su módulo.
- **Búsqueda al escribir** por producto u observación; **filtros** por producto, tipo, origen, rango de fechas y papelera; paginación.
- **Rutas web** (`auth`): `/inventario` (CRUD de ajustes), `POST /inventario/{id}/restaurar`. **API** (`auth:sanctum`, 60/min): las mismas bajo `/api/inventario`.

## Módulo Empleados y cuentas de acceso

CRUD sobre las migraciones `empleados`, `personas` y `users`. Cardinalidades: Empleado → Persona exactamente 1 (1:1, `persona_id` unique); Empleado → Cargo exactamente 1 (N:1); Empleado 1 → Usuario 0..1 (`users.empleado_id` unique); Usuario → Rol exactamente 1 (N:1).

| Capa | Archivo |
|---|---|
| Modelos | `Empleado`; `User::esAdministrador()` y `tieneAcceso()`; `Rol::ADMINISTRADOR` |
| Permisos | `config/permisos.php` con el middleware `permiso`; middleware `acceso` (`AccesoActivo`) en todas las rutas privadas |
| Validación | `app/Http/Requests/Empleado/{Index,Store,Update}EmpleadoRequest.php` |
| Listado | `app/Queries/EmpleadoQuery.php` |
| Escrituras | `app/Services/EmpleadoService.php` |
| Web / API | `Web/EmpleadoController`, vistas `resources/views/empleados/*`; `Api/EmpleadoController`, `EmpleadoResource` |

- **Solo el rol Administrador** entra al módulo (web y API; 403 para los demás). El enlace del menú solo se muestra a administradores.
- **Correo único en todo el sistema** (`app/Rules/CorreoDisponible.php`, también en clientes y proveedores): un correo no puede estar ya en otra persona, otra empresa ni en la cuenta de acceso de otra persona, sin distinguir mayúsculas. El mismo empleado sí puede usar el mismo correo como personal y de acceso.
- **Cuenta opcional**: usuario, correo de acceso, contraseña (mín. 8, letras y números, guardada con bcrypt) y rol. Al editar, la contraseña vacía se conserva; si se cambia la de otra persona, sus tokens y sesiones se cierran.
- **El acceso sigue al empleado**: `users` no tiene papelera ni auditoría, así que la cuenta nunca se borra (su id sigue siendo válido en `created_by`). Dar de baja al empleado revoca tokens, cierra sesiones y el middleware `acceso` bloquea cualquier sesión o token que quede; restaurarlo devuelve el acceso.
- Nadie puede darse de baja ni quitarse el rol de administrador a sí mismo: siempre queda al menos un administrador.
- Si el DNI ya es de una persona registrada (por ejemplo, un cliente), se muestra su nombre y hay que confirmarlo (en la API, repitiendo el DNI en `confirmar_dni`). Se reutiliza la persona **sin cambiar sus datos**.
- La **fecha de contratación** se registra al crear y no se edita.
- **Nombres de personas** (empleados y clientes naturales, `app/Http/Requests/Concerns/ValidaNombrePersona.php`): primer nombre, segundo nombre, primer apellido y segundo apellido por separado (los segundos son opcionales) y **fecha de nacimiento** obligatoria, mayor de 18 años (`Persona::EDAD_MINIMA`; el DNI se emite a esa edad). No admiten números. `Persona::nombreCompleto()` los une.
- **Búsqueda al escribir** por nombre, DNI, correo o usuario; **filtros** por cargo, rol, con/sin cuenta y papelera; paginación por apellido.
- **Rutas web** (`auth`, `acceso`, `permiso`): `/empleados` (CRUD), `POST /empleados/{id}/restaurar`. **API**: las mismas bajo `/api/empleados`.

## Módulo Clientes

CRUD sobre la migración `2026_12_12_200025_create_clientes_table.php`: un cliente apunta a **una persona o una empresa** (1:1, `unique` en cada FK y CHECK `chk_clientes_un_tipo`).

| Capa | Archivo |
|---|---|
| Modelos | `Cliente` (belongsTo Persona/Empresa, hasMany DireccionCliente), `Empresa`, `DireccionCliente`; `Persona::cliente()` hasOne |
| Validación | `app/Http/Requests/Cliente/{Index,Store,Update}ClienteRequest.php` (reglas según el tipo; DNI 13 dígitos, RTN 14) |
| Listado | `app/Queries/ClienteQuery.php` |
| Escrituras | `app/Services/ClienteService.php` (cliente + persona/empresa en una transacción) |
| Web / API | `Web/ClienteController`, vistas `resources/views/clientes/*`; `Api/ClienteController`, `ClienteResource` |

- **Búsqueda al escribir** por palabras en cualquiera de los nombres y apellidos, razón social, DNI, RTN y correo; **filtros** por tipo (natural/jurídico) y papelera; 15 por página (en la API, `per_page`: 10/15/25/50).
- **Rutas web** (`auth`): `/clientes` (CRUD) y `POST /clientes/{id}/restaurar`. **API** (`auth:sanctum`, 60/min): `GET|POST /api/clientes`, `GET|PUT|DELETE /api/clientes/{id}`, `POST /api/clientes/{id}/restaurar`.
- El tipo se elige al crear y no cambia. Al eliminar un cliente su persona o empresa se conserva (puede ser empleado o proveedor).
- **Persona o empresa ya registrada**: si el DNI es de un empleado (o el RTN de un proveedor), se pide confirmarlo (`confirmar_dni` / `confirmar_rtn`, con el mismo documento). Se reutiliza sin cambiar sus datos y solo se agregan los teléfonos nuevos (`TelefonoService::agregar`); debe quedar al menos uno. Si ya es cliente (aunque esté en la papelera) se rechaza.
- **Nuevo cliente sin salir**: ventas, cotizaciones y pedidos tienen el botón «Nuevo cliente», que abre un diálogo (`clientes/_dialogo.blade.php`, `resources/js/dialogos.js`). Envía a `POST /clientes` con `Accept: application/json`, que responde 201 con el cliente, y lo deja elegido.
- **Teléfonos** (`telefonos[]`, de 1 a 5): deben tener 8 dígitos y se guardan como `9999-1111`, aunque se escriban con espacios o `+504`. Además, se guardan en la persona o la empresa con `TelefonoService` (el mismo que usa Proveedores), así que un cliente jurídico que también es proveedor comparte los números. El listado los muestra y la búsqueda los encuentra.

## Módulo Direcciones de clientes

CRUD sobre la migración `2026_12_12_200026_create_direcciones_cliente_table.php`: **DireccionCliente → Cliente exactamente 1 (N:1)**; un cliente tiene 0..N direcciones. Cada pedido a domicilio apunta a una de ellas; con pedidos pendientes no se puede eliminar.

| Capa | Archivo |
|---|---|
| Modelo | `DireccionCliente` (belongsTo Cliente con papelera, `textoCompleto()`) |
| Validación | `app/Http/Requests/Direccion/{Index,Store,Update}DireccionRequest.php` (cliente activo; dirección 5–255, ciudad 3–100) |
| Listado | `app/Queries/DireccionQuery.php` |
| Escrituras | `app/Services/DireccionService.php` |
| Web / API | `Web/DireccionController`, vistas `resources/views/direcciones/*`; `Api/DireccionController`, `DireccionResource` |

- **Búsqueda al escribir** por palabras en dirección, referencia, ciudad y nombre/DNI/RTN del cliente; **filtros** por ciudad, cliente (`cliente_id`) y papelera; 15 por página (en la API, `per_page`: 10/15/25/50).
- **Se manejan desde la ficha del cliente**: «+ Agregar dirección», editar y eliminar vuelven a ese cliente; no tienen entrada propia en el menú. La lista `/direcciones?cliente_id=` queda para su papelera. La ciudad sugiere las ya registradas (Choluteca por defecto).
- El cliente de una dirección no cambia al editarla. Restaurar exige que el cliente esté activo.
- **Rutas web** (`auth`): `/direcciones` (CRUD) y `POST /direcciones/{id}/restaurar`. **API** (`auth:sanctum`, 60/min): `GET|POST /api/direcciones`, `GET|PUT|DELETE /api/direcciones/{id}`, `POST /api/direcciones/{id}/restaurar`.

## Módulo Vehículos

CRUD sobre las migraciones `vehiculos`, `modelos_vehiculo` y `marcas_vehiculo`. Cardinalidades: Vehículo → Modelo exactamente 1 (N:1); Modelo → Marca exactamente 1 (N:1, `unique(marca_vehiculo_id, nombre)`); Modelo → Tipo exactamente 1 (N:1). La marca y el tipo no se guardan en el vehículo: se obtienen de su modelo (una Hilux siempre es pickup), así la base queda en 3FN. Cada ruta de reparto usa un vehículo; no se elimina uno con rutas programadas o en curso.

| Capa | Archivo |
|---|---|
| Modelos | `Vehiculo`, `ModeloVehiculo`, `MarcaVehiculo`, `TipoVehiculo` |
| Validación | `app/Http/Requests/Vehiculo/{Index,Store,Update}VehiculoRequest.php` |
| Listado | `app/Queries/VehiculoQuery.php` |
| Escrituras | `app/Services/VehiculoService.php` (vehículo + marca y modelo en una transacción) |
| Web / API | `Web/VehiculoController`, vistas `resources/views/vehiculos/*`; `Api/VehiculoController`, `VehiculoResource` |

- **Orden del formulario: tipo → marca → modelo.** El tipo filtra las marcas sugeridas y la marca filtra los modelos (`resources/js/vehiculo-form.js`). `CatalogosSeeder` trae marcas y modelos comunes con su tipo. Si existen se reutilizan sin distinguir mayúsculas; si no, se crean al guardar. No tienen pantalla propia.
- **Tipo**: pertenece al modelo. Si se escribe un modelo ya registrado de otro tipo, el formulario lo avisa y usa el del modelo; el servidor ignora el tipo enviado para un modelo registrado y solo lo exige para un modelo nuevo.
- **Placa** única (también frente a la papelera), de 5 a 10 letras y números; se guarda en mayúsculas, sin espacios ni guiones: `haa-1234` y `HAA 1234` son `HAA1234`.
- **Año** (número de 4 dígitos, de 1950 al próximo año, `Vehiculo::ANIO_MINIMO`; se aceptan vehículos de segunda) y **color** (lista cerrada `Vehiculo::COLORES`) son opcionales. Restaurar exige que el tipo, el modelo y la marca estén activos.
- **Búsqueda al escribir** por placa, marca, modelo o color; **filtros** por tipo, marca y papelera; 15 por página (en la API, `per_page`: 10/15/25/50).
- **Rutas web** (`auth`): `/vehiculos` (CRUD) y `POST /vehiculos/{id}/restaurar`. **API** (`auth:sanctum`, 60/min): las mismas bajo `/api/vehiculos` y `GET /api/vehiculos/catalogos` (tipos, marcas, modelos con su tipo, colores y rango de años).

## Módulo Rutas

CRUD sobre las migraciones `rutas` y `ruta_empleados`. Cardinalidades: Ruta → Vehículo y Estado exactamente 1 (N:1); Ruta N:M Empleado a través de `ruta_empleados` (entidad de asociación auditada con su rol y `unique(ruta_id, empleado_id)`). Los pedidos se asignan a una ruta desde su propio módulo: al iniciarla pasan a «En ruta», y no se finaliza hasta entregarlos o devolverlos.

| Capa | Archivo |
|---|---|
| Modelos | `Ruta`, `RutaEmpleado`; inversas en `Vehiculo`, `Empleado`, `EstadoRuta` y `RolRuta` |
| Validación | `app/Http/Requests/Ruta/{Index,Store,Update}RutaRequest.php` |
| Listado | `app/Queries/RutaQuery.php` |
| Escrituras | `app/Services/RutaService.php` (ruta + personal en una transacción y cambios de estado) |
| Web / API | `Web/RutaController`, vistas `resources/views/rutas/*`; `Api/RutaController`, `RutaResource` |

- **Estados:** Programada → En curso → Finalizada, o Programada → Cancelada. Solo cambian con «Iniciar», «Finalizar» y «Cancelar»; el servidor registra las horas de salida y regreso.
- **Iniciar** exige que sea el día programado, que tenga conductor y que ni el vehículo ni el personal estén en otra ruta en curso.
- **Personal:** un conductor (`conductor_id`, opcional al programar: «— Asignar después —») y hasta 4 repartidores (`repartidores`, lista de ids), en cajas separadas. El cargo decide quién puede ir en cada papel: por defecto conduce el cargo Conductor y ayudan Repartidor o Bodeguero (`config/ferreteria.php`, clave `rutas`).
- **Disponibilidad por fecha:** un vehículo o empleado no puede ir en dos rutas programadas o en curso el mismo día. El formulario muestra lo ocupado ese día («ocupado en RUT-000003») y, al cambiar la fecha, lo vuelve a consultar (`GET /rutas/disponibilidad?fecha=`, `resources/js/ruta-form.js`). El servidor lo comprueba de nuevo al guardar (`RutaService`).
- Solo se editan rutas programadas (fecha de hoy en adelante) y solo se eliminan programadas o canceladas. Restaurar exige vehículo y personal activos.
- No se puede eliminar un vehículo ni dar de baja a un empleado con rutas programadas o en curso.
- El código `RUT-000001` lo asigna el servidor.
- **Búsqueda al escribir** por código, placa, personal u observación; **filtros** por estado, vehículo, fechas y papelera; 15 por página (en la API, `per_page`: 10/15/25/50).
- **Rutas web** (`auth`): `/rutas` (CRUD) y `POST /rutas/{id}/{iniciar|finalizar|cancelar|restaurar}`. **API** (`auth:sanctum`, 60/min): las mismas bajo `/api/rutas` y `GET /api/rutas/catalogos`.

## Módulo Pedidos

CRUD sobre las migraciones `pedidos` y `detalle_pedido`. Lo usan los empleados para registrar lo que se entrega a domicilio o se retira en tienda. Cardinalidades: Pedido → Cliente, Tipo de entrega, Empleado y Estado exactamente 1 (N:1); → Venta, Método de pago, Dirección y Ruta 0..1; Pedido 1 → Detalle 1..N; una venta puede tener varios pedidos (entregas parciales).

| Capa | Archivo |
|---|---|
| Modelos | `Pedido`, `DetallePedido`; inversas en `Cliente`, `Empleado`, `Venta`, `Ruta`, `DireccionCliente`, `MetodoPago` y los catálogos |
| Validación | `app/Http/Requests/Pedido/{Index,Store,Update}PedidoRequest.php`, `AsignarRutaRequest.php` |
| Listado | `app/Queries/PedidoQuery.php` |
| Escrituras | `app/Services/PedidoService.php`; `RutaService` (salida de la ruta) y `VentaService::crearDesdePedido` |
| Web / API | `Web/PedidoController`, vistas `resources/views/pedidos/*`, `resources/js/pedido-form.js`; `Api/PedidoController`, `PedidoResource` |

- **Dos formas de registrarlo:**
  - *Encargo* por WhatsApp o llamada (se paga al recibir): usa el precio de venta vigente. Al editar, los productos que ya estaban conservan su precio. Los productos se agregan tocando las tarjetas del catálogo, igual que en el punto de venta (`ventas/_catalogo.blade.php` con `destino = pedido`).
  - *Entrega de una venta*: desde una venta pagada, con «Programar entrega a domicilio». **Siempre es a domicilio**: si el cliente se lo lleva no hace falta pedido. Solo lleva productos de esa venta y hasta lo que falte por entregar; no mueve inventario porque ya salió con la venta.
  - No hay «canal»: el sistema guarda solo `desde_venta` (sí/no), que decide si el pedido mueve inventario.
- **Estados:** Recibido → Preparando → En ruta → Entregado; si se retira en tienda, pasa de Preparando a Entregado. Recibido y Preparando pueden cancelarse. **«Volver a recibido»** deshace una preparación hecha por error. «No se entregó» lo regresa a Preparando, sin ruta. La ficha del pedido dice cuál es el siguiente paso.
- **Inventario:** «Preparar» registra «Salida por pedido» y exige existencia; «Cancelar» después de preparar registra «Devolución por cancelación» y «Volver a recibido», «Devolución por pedido no preparado».
- **Venta:** al entregar un pedido que se paga al recibir se generan su venta y su factura (si hay CAI vigente). El **costo de envío** se guarda en el pedido y se cobra aparte: no entra en la venta ni en la factura.
- **Ruta:** solo a domicilio y solo rutas programadas. Cancelar o eliminar la ruta deja sus pedidos sin ruta.
- La **entrega estimada** es obligatoria y no puede estar en el pasado; un pedido atrasado se puede editar sin cambiarla.
- Solo se editan los recibidos y solo se eliminan recibidos o cancelados. No se puede anular una venta ni eliminar un cliente o una dirección con pedidos pendientes.
- **Búsqueda al escribir** por código, cliente, DNI, RTN, dirección o ruta; **filtros** por estado, tipo de entrega, origen (encargo o venta), fechas y papelera (en la API también `ruta_id` y `venta_id`); 15 por página (en la API, `per_page`: 10/15/25/50).
- **Ruta nueva desde el pedido**: en el detalle, «Crear una ruta nueva para este pedido» pide fecha y vehículo; la ruta queda programada sin conductor ni repartidores, que se asignan después en Rutas (`PedidoService::asignarRutaNueva`).
- **Rutas web** (`auth`): `/pedidos` (CRUD), `PUT /pedidos/{id}/ruta`, `POST /pedidos/{id}/ruta-nueva` y `POST /pedidos/{id}/{preparar|regresar|entregar|devolver|cancelar|restaurar}`. **API** (`auth:sanctum`, 60/min): las mismas bajo `/api/pedidos` y `GET /api/pedidos/catalogos`.

## Módulo Cotizaciones

CRUD sobre las migraciones `cotizaciones` (encabezado) y `detalle_cotizacion` (líneas). Cardinalidades: Cotización → Cliente, Empleado y Estado exactamente 1 (N:1); Cotización 1 → Detalle 1..N (mínimo una línea, regla de la aplicación); Detalle → Producto exactamente 1.

| Capa | Archivo |
|---|---|
| Modelos | `Cotizacion`, `DetalleCotizacion`; inversas en `Cliente`, `Empleado` y `EstadoCotizacion` |
| Validación | `app/Http/Requests/Cotizacion/{Index,Store,Update}CotizacionRequest.php` |
| Listado | `app/Queries/CotizacionQuery.php` (total calculado en la BD) |
| Escrituras | `app/Services/CotizacionService.php` (encabezado + líneas en una transacción) |
| Web / API | `Web/CotizacionController`, vistas `resources/views/cotizaciones/*`, `resources/js/cotizacion-lineas.js`; `Api/CotizacionController`, `CotizacionResource` |

- El servidor asigna el **código** (`COT-000001`…), el **empleado** (el del usuario con sesión o token), el estado inicial **Pendiente** y la auditoría. El **total** no se guarda: es la suma de cantidad × precio de las líneas.
- **Búsqueda al escribir** por código y datos del cliente; **filtros** por estado, rango de fechas y papelera; 15 por página (en la API, `per_page`: 10/15/25/50), más recientes primero.
- Solo se editan las cotizaciones **Pendientes**; al editar, las líneas anteriores pasan a la papelera (borrado suave auditado) y se crean las nuevas. El estado **Convertida** lo asignará el módulo de Ventas: no se puede elegir ni eliminar.
- El formulario funciona sin JavaScript (filas de reserva; las vacías se ignoran). Con JavaScript se agregan o quitan líneas, se propone el precio de venta y se calculan subtotales y total.
- **ISV**: la tabla, el detalle y el listado muestran subtotal, ISV (15 %) y total con ISV (`Cotizacion::impuestoDe()` y `conIsv()`); la API agrega `impuesto` y `total_con_isv`. En la base solo se guardan las líneas.
- **Última edición**: cambiar solo las líneas también registra quién y cuándo (`ModelBase::marcarEditado()`).
- **PDF**: «Descargar PDF» genera el archivo con `barryvdh/laravel-dompdf` (`resources/views/pdf/cotizacion.blade.php`, plantilla común `pdf/_documento.blade.php`).
- **Imprimir**: botón «Imprimir» en el detalle. Hoja tamaño carta para imprimir, guardar como PDF o enviar al cliente: validez, líneas, subtotal, el ISV que se sumará al venderla, total y total en letras, con la nota «no es una factura». Avisa si está vencida, rechazada o convertida. Datos en `app/Queries/CotizacionImpresaQuery.php`.
- **Rutas web** (`auth`): `/cotizaciones` (CRUD), `GET /cotizaciones/{id}/imprimir`, `GET /cotizaciones/{id}/pdf` y `POST /cotizaciones/{id}/restaurar`. **API** (`auth:sanctum`, 60/min): `GET|POST /api/cotizaciones`, `GET|PUT|DELETE /api/cotizaciones/{id}`, `GET /api/cotizaciones/{id}/imprimir`, `GET /api/cotizaciones/{id}/pdf`, `POST /api/cotizaciones/{id}/restaurar`.

## Módulo Ventas

CRUD sobre las migraciones `ventas` y `detalle_venta`, que además usa `facturas`, `cai` y `movimientos_inventario`. Cardinalidades: Venta → Cliente 0..1 (null = consumidor final); → Empleado, Método de pago y Estado exactamente 1; → Cotización 0..1 (1:1, `unique`); Venta 1 → Detalle 1..N; Venta 1 → Factura 0..1 (1:1); Venta 1 → Movimientos de inventario 0..N.

| Capa | Archivo |
|---|---|
| Modelos | `Venta`, `DetalleVenta`, `Factura`, `Cai`, `MovimientoInventario`; inversas en `Cliente`, `Empleado`, `Cotizacion`, `Producto`, `MetodoPago`, `EstadoVenta` |
| Validación | `app/Http/Requests/Venta/{Index,Store}VentaRequest.php` |
| Listado | `app/Queries/VentaQuery.php` |
| Escrituras | `app/Services/VentaService.php`; `app/Services/InventarioService.php` (único punto que cambia la existencia) |
| Web / API | `Web/VentaController`, vistas `resources/views/ventas/*`; `Api/VentaController`, `VentaResource` |

- **Punto de venta**: «Nueva venta» muestra los productos en tarjetas con foto, precio y existencia (12 por página, «Ver más», búsqueda al escribir y filtro por categoría). Tocar una tarjeta agrega el producto a la venta o le suma 1; los agotados aparecen deshabilitados. Los datos vienen de `GET /buscar/catalogo` (`resources/js/pos.js`). Sin JavaScript la venta se arma con el buscador de cada línea.
- **Cobro** (`app/Http/Requests/Concerns/ValidaPago.php`): en **efectivo** se escribe con cuánto paga el cliente (`monto_recibido`); el servidor exige que alcance y la pantalla muestra el cambio. Con **tarjeta o transferencia** se pide la **referencia** del voucher o de la transferencia (`referencia_pago`), para cuadrar la caja con el banco; nunca datos de la tarjeta. El detalle y la factura muestran «Efectivo · pagó L 500.00, cambio L 12.50» o «Tarjeta · ref. 004512».
- **Precios e ISV**: el servidor cobra el precio de venta vigente (o el cotizado, si viene de una cotización) y suma el ISV (`config('ferreteria.isv')`, 15 %). Subtotal, impuesto y total quedan guardados.
- **Inventario**: cada línea registra una «Salida por venta» y exige existencia suficiente, con los productos bloqueados (`lockForUpdate`) para que dos cajas no vendan lo mismo. **Anular** registra «Devolución por anulación».
- **Factura**: si hay un CAI activo, de tipo 01 y no vencido, se emite con el siguiente correlativo (`000-001-01-00000025`); si no, la venta queda sin factura y se avisa. El CAI se administra en su propio módulo (ver abajo).
- **Imprimir la factura**: botón «Ver factura» en el detalle de la venta, con «Imprimir» y «Descargar PDF» (`resources/views/pdf/factura.blade.php`, dompdf). La hoja es tamaño carta y trae CAI, rango autorizado, fecha límite, ISV y total en letras (`app/Support/MontoEnLetras.php`). Si la venta está anulada, lo dice. Los datos salen de `app/Queries/FacturaQuery.php`.
- **Datos del negocio en la factura**: RTN, dirección, teléfono y correo se escriben en `.env` (`NEGOCIO_RTN`, `NEGOCIO_DIRECCION`, `NEGOCIO_TELEFONO`, `NEGOCIO_CORREO`). Mientras falte alguno, la pantalla avisa.
- **Cotización → venta**: botón «Convertir en venta» en el detalle de una cotización Pendiente o Aprobada; pasa a Convertida.
- **Editar** (solo ventas pagadas) corrige el cobro (método, monto recibido o referencia) y la **observación**. Los productos y montos no cambian, porque ya movieron el inventario y la factura se emitió con su correlativo: para eso se anula. Solo se eliminan (papelera) ventas anuladas. Con entregas pendientes no se puede anular.
- **Entregas**: el detalle de la venta lista sus pedidos con los productos y cantidades de cada entrega.
- **Búsqueda al escribir** por número de factura, n.º de venta, cotización o cliente; **filtros** por estado, método de pago, fechas y papelera.
- **Rutas web** (`auth`): `/ventas` (CRUD), `GET /ventas/{id}/factura`, `GET /ventas/{id}/factura/pdf`, `POST /ventas/{id}/anular`, `POST /ventas/{id}/restaurar`. **API** (`auth:sanctum`, 60/min): `GET|POST /api/ventas`, `GET|PUT|DELETE /api/ventas/{id}`, `GET /api/ventas/{id}/factura`, `GET /api/ventas/{id}/factura/pdf`, `POST /api/ventas/{id}/anular`, `POST /api/ventas/{id}/restaurar`.

## Módulo CAI

CRUD sobre la migración `cai`: Clave de Autorización de Impresión del SAR, que define el rango de correlativos y la fecha límite de las facturas. Cardinalidad: CAI 1 → Factura 0..N.

| Capa | Archivo |
|---|---|
| Modelo | `Cai` (uso del rango, situación y avisos) |
| Validación | `app/Http/Requests/Cai/{Index,Store,Update}CaiRequest.php` |
| Listado | `app/Queries/CaiQuery.php` |
| Escrituras | `app/Services/CaiService.php` |
| Web / API | `Web/CaiController`, vistas `resources/views/cai/*`; `Api/CaiController`, `CaiResource` |

- **Solo un CAI activo**: al activar uno (casilla o botón «Activar») los demás se desactivan en la misma transacción. No se activa uno vencido o agotado.
- **Sin rangos cruzados** entre CAI del mismo establecimiento, punto y tipo (darían números de factura repetidos).
- **Con facturas emitidas**: código, establecimiento, punto, tipo y rango inicial quedan fijos; el rango final no baja del último correlativo; no se puede eliminar (solo desactivar).
- Listado y detalle muestran usados, disponibles, siguiente número y avisos (≤ 50 correlativos o ≤ 30 días). Búsqueda al escribir por código o `000-001-01`; filtro por situación (activo, inactivo, vencido) y papelera. Al restaurar vuelve inactivo.
- **Rutas web** (`auth`): `/cai` (CRUD), `POST /cai/{id}/activar`, `POST /cai/{id}/restaurar`. **API** (`auth:sanctum`, 60/min): `GET|POST /api/cai`, `GET|PUT|DELETE /api/cai/{id}`, `POST /api/cai/{id}/activar`, `POST /api/cai/{id}/restaurar`.

## Posibles mejoras

- **Portal del cliente** (cuentas para que clientes frecuentes vean sus cotizaciones, facturas y pedidos): se evaluó y se dejó fuera. Es útil en cadenas grandes con muchos clientes empresariales; en una ferretería de este tamaño los clientes consultan y piden por teléfono o WhatsApp, y la tienda les imprime o envía en PDF la cotización o la factura (hojas imprimibles ya incluidas). Implementarlo exigiría `clientes.user_id`, un rol Cliente y que cada consulta del portal filtre por el cliente de la sesión.

## Pruebas

```bash
php artisan test
```

## Postman

Importe `docs/postman/coleccion.json`. Ejecute **Login** con un usuario existente; el token se guarda automáticamente en la variable `token`.
