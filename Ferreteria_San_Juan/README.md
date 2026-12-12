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

`AdministradorInicialSeeder` crea Persona → Empleado → Usuario con rol y cargo «Administrador»; `CatalogosAccesoSeeder` carga cargos y roles. Los seeders se niegan a ejecutarse en producción.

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
| Pruebas | `tests/Feature/ApiAuthTest.php`, `WebAuthTest.php`, `ModelBaseTest.php`, `InicializacionSistemaTest.php` — base SQLite en memoria |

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

## Pruebas

```bash
php artisan test
```

## Postman

Importe `docs/postman/coleccion.json`. Ejecute **Login** con un usuario existente; el token se guarda automáticamente en la variable `token`.
