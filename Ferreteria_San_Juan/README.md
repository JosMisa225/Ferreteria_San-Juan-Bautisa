# Ferretería San Juan Bautista

Proyecto final de Programación Web (ISC-305). Aplicación Laravel con pantallas Blade (SSR) y API protegida con Sanctum.

## Requisitos

- PHP 8.3 o superior (probado con PHP 8.5) y Composer
- Node.js y npm (para compilar Tailwind con Vite)
- MySQL (configuración actual de `.env`); las pruebas usan SQLite en memoria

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

`AdministradorInicialSeeder` crea Persona → Empleado → Usuario con rol y cargo «Administrador»; `CatalogosAccesoSeeder` carga cargos y roles. `CatalogosSeeder` carga los demás catálogos con los valores del diseño DBML (categorías, unidades, estados, tipos de movimiento, métodos de pago…); marcas y marcas de vehículo quedan vacías. Todos son idempotentes: `php artisan db:seed --class=CatalogosSeeder` no duplica registros. `ProductosSeeder` agrega 20 productos de prueba fijos (4 por categoría, sin marca y con existencia 0). `ClientesSeeder` agrega 10 clientes de prueba (7 naturales y 3 jurídicos, DNI y RTN ficticios). Los seeders se niegan a ejecutarse en producción.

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
| Pruebas | `tests/Feature/ApiAuthTest.php`, `WebAuthTest.php`, `ModelBaseTest.php`, `InicializacionSistemaTest.php`, `Productos/*`, `Clientes/*` — base SQLite en memoria |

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

Todos los usuarios autenticados comparten el mismo acceso: aún no hay roles ni políticas.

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

- **Búsqueda al escribir** (300 ms) en código, nombre, modelo y marca; **filtros** por categoría, estado, existencia bajo el mínimo y papelera; paginación de 10/15/25/50 que conserva los criterios. Sin JavaScript funciona como formulario GET normal.
- **Rutas web** (`auth`): `/productos`, `/productos/create`, `/productos/{id}`, `/productos/{id}/edit`, `POST /productos/{id}/restaurar`.
- **Rutas API** (`auth:sanctum`, 60/min): `GET|POST /api/productos`, `GET|PUT|DELETE /api/productos/{id}`, `POST /api/productos/{id}/restaurar`. Papelera: `GET /api/productos?ver=eliminados`.
- `existencia` no se edita en el CRUD: inicia en 0 y cambiará con compras, ventas y ajustes (kardex). `codigo` es único incluso frente a productos en la papelera (restaure en vez de duplicar).
- Un producto solo puede referenciar catálogos activos, y no se restaura si alguno de ellos está eliminado.

## Módulo Clientes

CRUD sobre la migración `2026_12_12_200025_create_clientes_table.php`: un cliente apunta a **una persona o una empresa** (1:1, `unique` en cada FK y CHECK `chk_clientes_un_tipo`).

| Capa | Archivo |
|---|---|
| Modelos | `Cliente` (belongsTo Persona/Empresa, hasMany DireccionCliente), `Empresa`, `DireccionCliente`; `Persona::cliente()` hasOne |
| Validación | `app/Http/Requests/Cliente/{Index,Store,Update}ClienteRequest.php` (reglas según el tipo; DNI 13 dígitos, RTN 14) |
| Listado | `app/Queries/ClienteQuery.php` |
| Escrituras | `app/Services/ClienteService.php` (cliente + persona/empresa en una transacción) |
| Web / API | `Web/ClienteController`, vistas `resources/views/clientes/*`; `Api/ClienteController`, `ClienteResource` |

- **Búsqueda al escribir** por palabras en nombre, apellido, razón social, DNI, RTN y correo; **filtros** por tipo (natural/jurídico) y papelera; paginación 10/15/25/50.
- **Rutas web** (`auth`): `/clientes` (CRUD) y `POST /clientes/{id}/restaurar`. **API** (`auth:sanctum`, 60/min): `GET|POST /api/clientes`, `GET|PUT|DELETE /api/clientes/{id}`, `POST /api/clientes/{id}/restaurar`.
- El tipo se elige al crear y no cambia. Al eliminar un cliente su persona o empresa se conserva (puede ser empleado, contacto o proveedor). Direcciones y teléfonos se gestionarán en su propio CRUD; el detalle ya muestra las direcciones.

## Pruebas

```bash
php artisan test
```

## Postman

Importe `docs/postman/coleccion.json`. Ejecute **Login** con un usuario existente; el token se guarda automáticamente en la variable `token`.
