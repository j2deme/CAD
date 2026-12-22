# Plataforma CAD

Sistema para gestión de capacitaciones internas, externas y diplomados desarrollado en Laravel.

## Documentación técnica

La documentación del repositorio está indexada en [`docs/README.md`](docs/README.md). Puntos de entrada principales:

- [Arquitectura](docs/arquitectura.md): stack, módulos, roles, flujos y deuda técnica.
- [Desarrollo y CI](docs/desarrollo.md): entorno, seeders, pruebas, GitHub Actions y checklist previo al push.
- [API](docs/api.md): contrato de la API Sanctum y cómo extenderla.
- [Despliegue](docs/despliegue.md): runbook de instalación limpia en producción con Docker.
- [Decisiones](docs/decisiones.md): registro de decisiones y pendientes.

## Documentación operativa

Con una sesión activa, la sección **Documentación** presenta el mapa operativo por actores, recorridos de navegación y procesos de la plataforma, con diagramas y escenarios descriptivos. Se puede acceder desde los menús principales o en `/documentacion`.

Los escenarios de comportamiento actual se conservan en `features/actual/` y se muestran en la página. Los escenarios BDD que ya existían en `features/` aparecen aparte para contrastarlos, no como comportamiento verificado. Ninguno constituye por sí solo una suite de pruebas automatizadas ni una aprobación de las reglas. Cuando cambie la aplicación, hay que revisar escenarios, resúmenes y diagramas: no se generan automáticamente a partir del código. No incluir datos personales ni registros reales.

## Auditoría de rutas

La fotografía actual de rutas, nombres, middleware y referencias internas está en [`docs/auditoria-rutas.md`](docs/auditoria-rutas.md), con el inventario completo y filtrable en [`docs/inventario-rutas.csv`](docs/inventario-rutas.csv). Es un snapshot de referencia; se debe regenerar después de cambios en rutas o consumidores.

## Base de datos y seeders

El estado del esquema, las decisiones aplicadas y la propuesta semántica en bloque están en [`docs/plan-estandarizacion-base-datos.md`](docs/plan-estandarizacion-base-datos.md), [`docs/diccionario-datos.md`](docs/diccionario-datos.md) y [`docs/aclaraciones-vocabulario.md`](docs/aclaraciones-vocabulario.md). La instalación base usa `php artisan migrate --force` seguido de `php artisan db:seed`; `DemoSeeder` (solo `local`) y `PruebasSeeder` (solo `testing`) se ejecutan de forma explícita y separada.

## Requisitos del Sistema

### Software Necesario
- **PHP**: 8.1 o superior
- **Composer**: 2.0 o superior  
- **Node.js**: 16.0 o superior
- **npm**: 8.0 o superior
- **MySQL**: 8.0 o superior
- **Git**: Para clonar el repositorio

### Extensiones de PHP Requeridas
```bash
# Instalar estas extensiones de PHP
php-mysql
php-mbstring
php-xml
php-curl
php-zip
php-gd
php-json
php-tokenizer
php-openssl
php-fileinfo
php-bcmath
```

### Verificar Instalación de Extensiones
```bash
# Verificar que PHP tenga las extensiones
php -m | grep mysql
php -m | grep mbstring
php -m | grep xml
php -m | grep curl
php -m | grep zip
php -m | grep gd
```

## Instalación

### 1. Clonar el Repositorio
```bash
git clone [URL_DEL_REPOSITORIO]
cd CapacitacionInterna
```

### 2. Instalar Dependencias PHP
```bash
# Verificar versión de PHP
php --version

# Instalar dependencias con Composer
composer install --no-dev --optimize-autoloader
```

### 3. Configurar Variables de Entorno
```bash
# Copiar archivo de configuración
cp .env.example .env

# Generar clave de aplicación
php artisan key:generate
```

**Editar el archivo `.env` con tus datos:**
```env
APP_NAME="Plataforma de Capacitación"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=CAD
DB_USERNAME=cap_docente
DB_PASSWORD=<contraseña-de-base-de-datos>

# Solo para crear la primera cuenta; nunca guardar valores reales en Git.
INITIAL_ADMIN_EMAIL=<correo-administrativo>
INITIAL_ADMIN_PASSWORD=<contraseña-unica-de-al-menos-12-caracteres>
```

La siembra exige un correo válido y una contraseña de al menos 12 caracteres al crear la primera cuenta. Si ya existe con rol `admin`, no modifica su contraseña; si existe sin ese rol, aborta sin otorgarle privilegios. Retira `INITIAL_ADMIN_PASSWORD` del entorno tras la instalación y ejecuta `php artisan config:clear` antes de regenerar la caché de configuración: `config:cache` puede guardar valores secretos en disco. La contraseña debe entregarse por un canal seguro y cambiarse tras el primer acceso.

### 4. Configurar Base de Datos
```bash
# Crear base de datos y usuario MySQL
mysql -u root -p

CREATE DATABASE CAD;
CREATE USER 'cap_docente'@'localhost' IDENTIFIED BY '<contraseña-unica-de-base-de-datos>';
GRANT ALL PRIVILEGES ON CAD.* TO 'cap_docente'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 5. Ejecutar Migraciones
```bash
# Crear tablas en la base de datos
php artisan migrate --force

# Insertar datos mínimos de instalación (idempotente)
php artisan db:seed
```

Para datos de demostración en desarrollo local (no se ejecutan en la siembra principal):

```bash
# Solo APP_ENV=local
php artisan db:seed --class=DemoSeeder
```

Para datos deterministas de pruebas (solo APP_ENV=testing; la suite usa SQLite en memoria):

```bash
# Solo APP_ENV=testing
php artisan db:seed --class=PruebasSeeder
```

`DemoSeeder` y `PruebasSeeder` comparten un escenario sintético de capacitación, no cuentas ni registros entre entornos. Incluye cursos con resultados variados, solicitudes DNC con distintos estados y capacitación externa con folio ficticio. Los títulos se inspiran en la muestra local del listado docente; no se importan nombres, RFC, correos ni otros datos personales del Excel. El archivo `Listado Capacitación Docente por Academia.xlsx` es material de referencia local: no se versiona.

### 6. Instalar Dependencias Frontend
```bash
# Instalar dependencias Node.js
npm install

# Compilar assets para producción
npm run build
```

### 7. Configurar Permisos y Storage
```bash
# Crear enlace simbólico para archivos
php artisan storage:link

# Configurar permisos (Linux/Mac)
chmod -R 775 storage
chmod -R 775 bootstrap/cache

# En Windows: Dar permisos completos a las carpetas storage y bootstrap/cache
```

### 8. Iniciar la Aplicación
```bash
# Iniciar servidor de desarrollo
php artisan serve

# La aplicación estará disponible en: http://localhost:8000
```

## Configuración Adicional

### Para Servidor Web (Apache/Nginx)
- Configurar el documento root hacia la carpeta `public/`
- Habilitar mod_rewrite en Apache
- Configurar permisos de escritura en `storage/` y `bootstrap/cache/`

### Optimización para Producción
```bash
# Cachear configuración
php artisan config:cache

# Cachear rutas
php artisan route:cache

# Cachear vistas
php artisan view:cache

# Optimizar autoloader
composer install --no-dev --optimize-autoloader
```

## Comandos Útiles

### Laravel Artisan
```bash
# Limpiar caché
php artisan cache:clear
php artisan config:clear
php artisan view:clear
php artisan route:clear

# Regenerar optimizaciones
php artisan optimize

# Ver rutas disponibles
php artisan route:list
```

### Base de Datos
```bash
# Ejecutar migraciones
php artisan migrate

# Rollback de migraciones
php artisan migrate:rollback

# Resetear BD y ejecutar seeders
# Solo en desarrollo local: es destructivo y reconstruye la base con los datos mínimos
php artisan migrate:fresh --seed
```

## Solución de Problemas Comunes

### Error: "Class not found"
```bash
composer dump-autoload
```

### Error: Permisos de archivos
```bash
# Linux/Mac
sudo chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Windows: Propiedades → Seguridad → Dar control completo
```

### Error: "No application encryption key"
```bash
php artisan key:generate
```

### Error: Base de datos no conecta
- Verificar credenciales en `.env`
- Asegurar que MySQL esté ejecutándose
- Verificar que la base de datos `CAD` existe

### Assets no cargan correctamente
```bash
npm run build
php artisan view:clear
```
