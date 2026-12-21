# Desarrollo, pruebas y CI

Guía práctica para preparar el entorno, ejecutar la suite y entender qué valida GitHub Actions.

## Requisitos

- PHP 8.2 recomendado (el `composer.json` acepta `^8.1`; CI y contenedor usan 8.2)
- Composer 2
- Node.js 18 y npm (CI usa Node 18)
- MariaDB 11.8 / MySQL 8 (o SQLite solo para pruebas)
- Extensiones PHP: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `dom`, `gd`, `zip`, `intl`, `bcmath`, `curl`, `fileinfo`, `xml`, `tokenizer`, `openssl`, `exif`

## Entorno local

### Con Docker Compose (recomendado)

```bash
docker compose up -d
# Aplicación: http://localhost:8093
```

Servicios:

- `app`: imagen construida desde `Dockerfile` (php:8.2-fpm, Composer, Node 18). El `docker-entrypoint.sh` restaura `vendor` y `public/build` si el bind mount los tapa, genera `APP_KEY` solo si falta, crea `storage:link` y arranca php-fpm.
- `nginx`: sirve el proyecto en el puerto `8093`.

Variables opcionales del entrypoint:

- `AUTO_MIGRATE=true`: ejecuta `php artisan migrate --force` al arrancar.
- `FIX_PERMS=true`: aplica `chown` a `storage` y `bootstrap/cache` (por defecto no se hace para no penalizar bind mounts de Windows/WSL).

### Sin Docker

Seguir [README raíz](../README.md): `composer install`, `cp .env.example .env`, `php artisan key:generate`, configurar base de datos, `php artisan migrate --force`, `php artisan db:seed`, `npm install && npm run build`, `php artisan serve`.

## Variables de entorno relevantes

| Variable | Uso |
|---|---|
| `APP_ENV` | `local`, `testing` o `production`. Controla qué seeders de escenario pueden ejecutarse. |
| `DB_*` | Conexión MariaDB/MySQL. `.env.example` apunta a `capinterna` con usuario `root`. |
| `INITIAL_ADMIN_EMAIL` / `INITIAL_ADMIN_PASSWORD` | Solo para la instalación inicial. Correo válido y contraseña de al menos 12 caracteres. Retirar la contraseña tras sembrar y ejecutar `php artisan config:clear` antes de regenerar caché de configuración. |
| `MAIL_*` | SMTP para verificación y recuperación. `.env.example` trae la configuración de Gmail/Workspace; las credenciales reales no se versionan. |

Nunca versionar `.env`, credenciales reales ni el Excel de referencia local.

## Seeders

| Seeder | Entorno | Qué crea |
|---|---|---|
| `DatabaseSeeder` | Todos | Datos mínimos idempotentes: departamentos, periodos, roles, cuenta admin inicial, perfil y asignación de rol. |
| `DemoSeeder` | Solo `APP_ENV=local` | Escenario ficticio integral (5 cuentas `@example.test`, 2 cursos, 4 solicitudes DNC, 4 capacitaciones externas, encuestas y calificaciones). |
| `PruebasSeeder` | Solo `APP_ENV=testing` | Cuenta técnica `pruebas@tecvalles.test` + el mismo escenario determinista. |

```bash
php artisan db:seed --force                          # instalación base (idempotente)
php artisan db:seed --class=DemoSeeder --force       # local
php artisan db:seed --class=PruebasSeeder --force    # testing
```

Los seeders de escenario se niegan a ejecutarse fuera de su entorno. No importan datos personales del Excel; solo reutilizan títulos de referencia.

## Pruebas

```bash
php artisan test                       # suite completa (219 pruebas, 2279 aserciones)
php artisan test --filter=NombreTest   # una prueba o clase
```

- `phpunit.xml` fuerza `APP_ENV=testing`, `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:` con `force="true"`, por lo que la suite nunca toca la base de desarrollo aunque `.env` apunte a MySQL.
- Organización: `tests/Feature/Auth` (sesión, tokens, cuentas inactivas), `BaseDatos` (esquema, reglas, semántica), `Dnc`, `Rutas` (invariantes, referencias, nombres canónicos y retirados), `Documentacion`, `Profile`.
- Las pruebas de `Rutas` y `Documentacion` son guardarraíles: si agregas o renombras rutas web de negocio, actualiza `config/rutas-compatibilidad.php` y `config/operational-documentation.php` según corresponda.
- Validación rápida de sintaxis: `php -l archivo.php`.

## Integración continua (GitHub Actions)

Workflow: `.github/workflows/validacion.yml`, nombre **Validación**.

### Disparadores

- `push` y `pull_request` en cualquier rama.
- Se omiten cambios que solo toquen `docs/**`, `redesign/**`, `**/*.md` o `*.xlsx`.
- `features/**` **sí** dispara CI porque la página `/documentacion` lee esos archivos y hay pruebas que los validan.
- `concurrency` agrupa por workflow y rama: un push nuevo cancela la ejecución anterior de la misma rama.

### Job `pruebas` (SQLite)

1. `cp .env.example .env`
2. `composer install --prefer-dist --no-interaction --no-progress` (con caché de Composer)
3. `npm ci` y `npm run build`
4. `php artisan key:generate --force`
5. `php artisan test`
6. `php artisan route:cache` → `route:clear`
7. `php artisan view:cache` → `view:clear`

### Job `mariadb` (matriz `base` y `pruebas`)

Servicio `mariadb:11.8.9-ubi` con base `cad_ci`.

1. `migrate --force` sobre base vacía
2. Siembra doble para comprobar idempotencia:
   - `base`: `db:seed` ×2 + `DemoSeeder` ×2
   - `pruebas`: `PruebasSeeder` ×2
3. Verificación de conteos exactos: **6 users, 2 cursos, 4 solicitudes_curso, 4 capacitaciones_externas**

Ambos escenarios usan `APP_ENV` distinto (`local` / `testing`) y credenciales iniciales temporales definidas solo en el workflow.

### Antes de hacer push

1. `php artisan test` en verde.
2. `npm ci && npm run build` sin errores.
3. `php artisan route:cache && php artisan route:clear` y `php artisan view:cache && php artisan view:clear`.
4. Si tocaste seeders, verificar los conteos esperados del job `mariadb` (6/2/4/4).
5. Revisar que `package-lock.json` y `composer.lock` estén sincronizados con sus manifiestos.
6. Confirmar que no se cuelan `.env`, credenciales ni el Excel.

> El primer run remoto se validó el 2026-12-21 (run `50914872762`): los tres jobs pasaron. El run inicial del mismo día falló por el bloqueo de malware de Composer sobre `laravel-lang/*`, resuelto al retirar esa dependencia (D-20 en [decisiones.md](decisiones.md)).

## Convenciones del proyecto

- **Rutas:** nombres canónicos en español; no reintroducir los nombres retirados listados en `config/rutas-compatibilidad.php`. Ver [plan-transicion-rutas.md](plan-transicion-rutas.md).
- **Base de datos:** tablas y columnas en español; modelos en convención Laravel con `$table` explícito cuando aplica. Ver [diccionario-datos.md](diccionario-datos.md).
- **Acciones que modifican estado:** usan `PUT`/`PATCH`/`DELETE` con formularios POST + `@method` y CSRF; `GET` no cambia estado.
- **BDD:** `features/plan/*.feature` documenta cambios planificados o implementados; `features/actual/*.feature` describe el comportamiento observable actual y alimenta `/documentacion`. Al cambiar comportamiento, revisar ambos.
- **Commits:** mensajes convencionales (`feat`, `fix`, `refactor`, `docs`, `test`, `ci`, `chore`) con alcance entre paréntesis.
- **Documentación:** actualizar el documento correspondiente de `docs/` en el mismo cambio que el código (ver [docs/README.md](README.md)).
