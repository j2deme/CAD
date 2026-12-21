# Arquitectura técnica

Descripción de alto nivel para orientar cambios sin releer todo el repositorio. Los detalles de esquema y rutas viven en [diccionario-datos.md](diccionario-datos.md) y [auditoria-rutas.md](auditoria-rutas.md).

## Stack

| Capa | Tecnología |
|---|---|
| Backend | Laravel 10 (`laravel/framework ^10.10`), PHP `^8.1` (CI y contenedor usan 8.2) |
| Base de datos | MariaDB 11.8 / MySQL; SQLite en memoria para pruebas |
| Vistas | Blade + Tailwind CSS + Alpine.js + Flowbite; Bootstrap legado en algunos módulos |
| Build | Vite 4 (`npm run build`) |
| Autenticación web | Laravel Breeze (sesión), verificación de correo y recuperación de contraseña |
| Autenticación API | Laravel Sanctum (tokens Bearer) |
| Documentos | DomPDF (`barryvdh/laravel-dompdf`) + Simple QrCode para constancias y verificación |
| Diagramas | Mermaid, solo en la página `/documentacion` |
| Contenedores | `Dockerfile` (php:8.2-fpm) + nginx 1.23 vía `docker-compose.yml`, puerto `8093` |

## Estructura del repositorio

```text
app/
  Http/Controllers/         Controladores web, Auth/ y Api/
  Http/Middleware/          RoleMiddleware, VerificarCuentaActiva y base de Laravel
  Models/                   Modelos Eloquent (esquema en español)
config/
  instalacion.php           Credenciales iniciales de instalación (solo entorno)
  operational-documentation.php  Mapa de actores, recorridos y procesos de /documentacion
  rutas-compatibilidad.php  Guardarraíl de nombres de ruta retirados
database/
  migrations/               53 migraciones
  seeders/                  DatabaseSeeder, DemoSeeder (local), PruebasSeeder (testing)
docs/                       Documentación técnica y de decisiones
features/
  actual/                   Escenarios del comportamiento observable actual
  plan/                     Especificaciones BDD de cambios planificados/implementados
redesign/                   Auditoría, propuesta y plan de rediseño UI/UX (sin implementar)
resources/views/            Vistas por módulo (vistas/, diplomados/, externa/, documentacion/, ...)
routes/
  web.php                   Rutas web de negocio (agrupadas por rol)
  auth.php                  Login, recuperación, verificación, contraseña y logout
  api.php                   API mínima Sanctum
tests/
  Feature/                  Auth, BaseDatos, Dnc, Rutas, Documentacion, Profile
  Unit/
```

## Módulos funcionales

| Módulo | Controladores principales | Rutas / vistas |
|---|---|---|
| Acceso, cuenta y perfil | `Auth/*`, `ProfileController` | `routes/auth.php`, `resources/views/auth`, `profile` |
| Inicio | `InicioController` | `/`, `/inicio`, `layouts/navigation` |
| Usuarios y roles | `UsuarioController`, `DepartamentoController`, `PeriodoController` | `vistas/usuarios`, `vistas/departamentos`, `vistas/periodos` |
| Cursos internos | `CursoController`, `CursoParticipanteController`, `InstructorController` | `vistas/cursos` |
| Encuestas y resultados | `EncuestaController` | `vistas/encuesta` |
| DNC y solicitudes | `SolicitarCursoController`, `SolicitudesController` | `vistas/DNC` |
| Diplomados | `DiplomadosController`, `ModuloController`, `SolicitudInstructorController` | `diplomados/` |
| Capacitación externa | `RegistroCapacitacionesExtController` | `externa/` |
| Constancias y verificación | `ConstanciaController`, `ConstanciaCursoController`, `ConstanciaDiplomadoController`, `VerificacionPublicaController` | `verificacion/`, PDFs |
| Documentación operativa | `DocumentacionController` | `documentacion/` |

## Roles y autorización

Los nombres canónicos viven en `App\Models\Role` y se comparan con `Role::normalizar()` (tolerante a mayúsculas, acentos y espacios):

- `admin`
- `Jefe departamento`
- `Subdirector Academico`
- `CAD`
- `Instructor`

El middleware `role` (`RoleMiddleware`) recibe uno o varios roles: `role:admin,CAD`. Si el usuario autenticado no tiene ninguno, redirige a `inicio` con error; si no está autenticado, a `login`.

`VerificarCuentaActiva` (alias `cuenta.activa`) se aplica a la API y a sesiones web: una cuenta con `estatus != 1` pierde el acceso en la siguiente petición sin borrar sus datos. El login también exige `estatus = 1`.

El registro público está deshabilitado: el alta de cuentas ocurre desde administración/CAD (`/register` está dentro del grupo `role:admin,CAD`). La cuenta inicial se crea con `INITIAL_ADMIN_EMAIL` / `INITIAL_ADMIN_PASSWORD` y `php artisan db:seed`.

## Flujo de una petición web

1. `RouteServiceProvider` carga `routes/web.php` con el grupo `web` y `routes/api.php` con prefijo `/api`.
2. Las rutas web se agrupan por `auth` + `role:...`; la ruta raíz `/` y `/inicio` resuelven el panel según el perfil.
3. Los controladores consultan modelos Eloquent y devuelven vistas Blade o PDFs.
4. Los errores de validación y permisos se muestran con los componentes de formulario y mensajes flash existentes.
5. La página `/documentacion` se alimenta de `config/operational-documentation.php` y de los archivos `features/actual/*.feature`; `DocumentacionTest` verifica que toda ruta web de negocio esté asociada a un proceso documentado.

## Persistencia

El esquema actual tiene **24 tablas** documentadas en [diccionario-datos.md](diccionario-datos.md). Grupos principales:

- **Identidad:** `users`, `roles`, `user_roles`, `datos_generales`, `departamentos`, `historial_usuarios`, `participantes`, `instructores`.
- **Capacitación interna:** `periodos`, `cursos`, `curso_participante`, `curso_instructor`, `solicitudes_curso`, `encuestas`.
- **Capacitación externa y diplomados:** `capacitaciones_externas`, `diplomados`, `modulos`, `calificacion_modulos`, `diplomado_participante`, `diplomado_instructor`.
- **Infraestructura:** `migrations`, `password_reset_tokens`, `failed_jobs`, `personal_access_tokens`.

Reglas relevantes:

- `users.nombre` se retiró; el nombre vive en `datos_generales`.
- `solicitudes_curso` usa borrado lógico (`deleted_at`): pendientes se eliminan físicamente, negadas se archivan y aceptadas se bloquean.
- `cursos.solicitud_curso_id` es nullable, único y con FK `ON DELETE SET NULL`: un curso atiende como máximo una solicitud DNC y la reversión conserva ambos registros.
- `historial_usuarios` se mantiene por eventos del modelo `User` al crear o cambiar `tipo`/`estatus`.
- Los pivotes tienen unicidad por pareja y convención de nombres (`curso_participante`, `curso_instructor`, `diplomado_participante`, `diplomado_instructor`, `user_roles`).

## Documentos y verificación pública

- Las constancias de cursos, diplomados y capacitación externa se generan con DomPDF.
- Los folios/números de registro se calculan por año y tipo; los QR apuntan a la verificación pública `/verificar/{numero}`.
- La verificación pública es accesible sin sesión y tiene su propio layout (`components/verificacion-layout.blade.php`).

## Frontend

- Blade con layouts compartidos (`layouts/app`, `app-diplomados`, `app-externa`, `dashboard`, `guest`).
- Tailwind + Alpine como base moderna; Flowbite para algunos componentes.
- Bootstrap sigue presente en vistas legadas de diplomados y capacitación externa; convive con Tailwind hasta completar el rediseño.
- `resources/js/app.js` arranca Alpine y carga Mermaid solo si existe un diagrama en la página.
- El plan de rediseño UI/UX está en `redesign/` y **no se ha implementado** todavía; ver [decisiones.md](decisiones.md).

## Integraciones externas

- **Correo:** SMTP (Gmail/Workspace) para verificación y recuperación; variables `MAIL_*` en `.env`.
- **Sanctum:** tokens de API; ver [api.md](api.md).
- **Almacenamiento:** disco local público (`storage:link`) para evidencias y documentos.

## Deuda técnica conocida

- Convivencia Bootstrap/Tailwind y estilos locales duplicados (objetivo del rediseño).
- Componentes Blade de Breeze sin capa de sistema de diseño institucional.
- API mínima; no hay endpoints de negocio.
- Falta una cuenta administrativa de prueba verificada para auditar pantallas exclusivas de administración y accesibilidad.
- Migración 53 pendiente de aplicar en entornos destino (ver [cierre-preproduccion.md](cierre-preproduccion.md)).
- Primer run remoto de GitHub Actions pendiente de validar.

## Dónde tocar según el cambio

| Necesidad | Puntos de entrada |
|---|---|
| Nueva pantalla o flujo web | `routes/web.php`, controlador, vista en `resources/views`, escenario en `features/actual` y proceso en `config/operational-documentation.php` |
| Nueva regla de datos | migración, modelo, diccionario y prueba en `tests/Feature/BaseDatos` |
| Nuevo rol o permiso | `App\Models\Role`, seeders de roles, middleware `role` en rutas y pruebas de `Rutas` |
| Nuevo endpoint API | `routes/api.php`, `app/Http/Controllers/Api`, prueba y `docs/api.md` |
| Cambio visual amplio | Coordinar con `redesign/plan-de-accion.md`; no cambiar rutas ni permisos desde ese frente |
