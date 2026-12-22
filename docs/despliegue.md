# Despliegue en producción (Docker, instalación limpia)

Escenario previsto: cada aplicación corre como una instancia Docker en el servidor de producción y la base de datos `CAD` se crea desde cero. Al ser una instalación nueva, `php artisan migrate --force` aplica las 53 migraciones (incluida la 53.ª del cierre de preproducción) y no hay datos previos que respaldar.

> Si en el futuro se despliega sobre una base con datos, hacer respaldo antes de migrar y revisar [cierre-preproduccion.md](cierre-preproduccion.md). Revertir la migración 53 pierde los vínculos DNC→curso.

## 1. Crear la base `CAD` y el usuario

En el servidor de base de datos (MariaDB/MySQL):

```sql
CREATE DATABASE CAD CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cad_app'@'%' IDENTIFIED BY '<contraseña-segura>';
GRANT ALL PRIVILEGES ON CAD.* TO 'cad_app'@'%';
FLUSH PRIVILEGES;
```

`DB_HOST` depende de cómo se conecte la instancia:

- **Base en otro contenedor de la misma red Docker:** usar el nombre del contenedor/servicio (p. ej. `mariadb`).
- **Base en el host del servidor:** usar la IP del host o `host.docker.internal`; en Linux añadir al servicio `app` de `docker-compose.yml`:

  ```yaml
  extra_hosts:
    - "host.docker.internal:host-gateway"
  ```

## 2. Código y `.env` en el servidor

```bash
git clone git@github.com:j2deme/CAD.git
cd CAD
git checkout main
cp .env.example .env
```

Editar `.env` (nunca versionarlo) con los valores de producción:

```env
APP_NAME="Plataforma CAD"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<dominio-o-ip>

DB_CONNECTION=mysql
DB_HOST=<host-de-base-de-datos>
DB_PORT=3306
DB_DATABASE=CAD
DB_USERNAME=cad_app
DB_PASSWORD=<contraseña-de-base-de-datos>

# Solo para la instalación inicial; retirar la contraseña después de sembrar.
INITIAL_ADMIN_EMAIL=<correo-administrativo-real>
INITIAL_ADMIN_PASSWORD=<contraseña-unica-de-al-menos-12-caracteres>

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=<cuenta-de-correo>
MAIL_PASSWORD=<contraseña-de-aplicación>
MAIL_FROM_ADDRESS="no-responder@tecvalles.mx"
MAIL_FROM_NAME="Coordinación de Actualización Docente (CAD)"

SESSION_SECURE_COOKIE=true   # solo si se sirve por HTTPS
```

`APP_KEY` puede dejarse vacío: `docker-entrypoint.sh` la genera una sola vez al arrancar si falta.

## 3. Construir y levantar la instancia

```bash
docker compose up -d --build
docker compose ps
docker compose logs -f app
```

- `app` construye la imagen (PHP 8.2-FPM, Composer, Node 18, assets de Vite y `vendor`) y su entrypoint restaura artefactos, genera `APP_KEY` si falta, crea `storage:link` y arranca php-fpm.
- `nginx` publica el sitio en el puerto **8093**. Si hay proxy inverso delante, apuntarlo a ese puerto.
- No hace falta `AUTO_MIGRATE=true`; las migraciones se ejecutan de forma explícita en el paso siguiente.

## 4. Migrar y sembrar (solo la primera vez)

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

Resultado esperado:

- **53 migraciones** aplicadas.
- Una cuenta administradora creada con `INITIAL_ADMIN_EMAIL` / `INITIAL_ADMIN_PASSWORD`, con su perfil, rol y adscripción inicial.
- Catálogos base (departamentos, periodos, roles) creados.

Verificar:

```bash
docker compose exec app php artisan migrate:status | tail -5
docker compose exec app php artisan tinker --execute="echo App\Models\User::count().' usuarios'.PHP_EOL;"
```

> No ejecutar `DemoSeeder` en producción: está restringido a `APP_ENV=local` y falla fuera de ese entorno. Tampoco hace falta `PruebasSeeder`.

## 5. Cerrar la instalación

1. Probar el acceso con la cuenta administradora en `APP_URL/login`.
2. Entregar la contraseña por canal seguro y cambiarla tras el primer acceso.
3. Retirar `INITIAL_ADMIN_PASSWORD` del `.env` del servidor.
4. Limpiar/regenerar cachés:

   ```bash
   docker compose exec app php artisan config:clear
   docker compose exec app php artisan config:cache
   docker compose exec app php artisan route:cache
   docker compose exec app php artisan view:cache
   ```

   `config:clear` debe ejecutarse **después** de retirar la contraseña inicial para que no quede guardada en `bootstrap/cache/config.php`.

5. Probar el correo (recuperación de contraseña o envío de prueba):

   ```bash
   docker compose exec app php artisan tinker --execute="Mail::raw('Prueba de correo CAD', fn(\$m) => \$m->to('<correo-destino>')->subject('Prueba CAD'));"
   ```

## 6. Verificación posterior

- `docker compose ps` con `app` en estado `healthy`.
- `docker compose exec app php artisan migrate:status` sin migraciones pendientes.
- Home y login responden por `APP_URL`.
- Inicio de sesión administrativo y cierre de sesión funcionan.
- `storage/logs/laravel.log` sin errores nuevos.
- Permisos de escritura correctos en `storage/` y `bootstrap/cache/` (si el bind mount da problemas de propietario, usar `FIX_PERMS=true` al levantar la instancia).

## 7. Actualizaciones posteriores

```bash
# Respaldo de la base antes de tocar esquema
mysqldump -h <host> -u cad_app -p CAD > respaldo_CAD_$(date +%F).sql

git pull origin main
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan config:clear
docker compose exec app php artisan route:clear
docker compose exec app php artisan view:clear
```

Si hay cachés de configuración/rutas/vistas en uso, regenerarlas tras limpiar.
