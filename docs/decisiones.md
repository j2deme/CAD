# Registro de decisiones

Bitácora breve de decisiones técnicas y funcionales ya tomadas. No sustituye a los planes detallados: cada entrada enlaza su fuente. Sirve para que una persona nueva entienda **por qué** el código está como está antes de cambiarlo.

## Cómo registrar una decisión nueva

Añadir una fila al final con: identificador corto, fecha, decisión en una o dos frases, estado (`vigente`, `superada`, `pendiente`) y enlace al documento, commit o prueba que la respalda. Si la decisión cambia una anterior, actualizar el estado de la fila previa en lugar de borrarla.

## Decisiones vigentes

| ID | Fecha | Decisión | Estado | Fuente |
|---|---|---|---|---|
| D-01 | 2026-12 | Mantener Laravel 10 + Blade + Tailwind + Alpine para la aplicación y el rediseño; no introducir React/Inertia. | vigente | `redesign/README.md` |
| D-02 | 2026-12 | El rediseño UI/UX se inspira en principios de shadcn/ui (componentes abiertos, componibles) sin copiar su identidad; parte de la identidad institucional. | vigente | `redesign/README.md` |
| D-03 | 2026-12 | El rediseño UI/UX no cambia rutas, middleware, permisos ni reglas operativas; avanza por fases con pilotos validados. | vigente | `redesign/plan-de-accion.md` |
| D-04 | 2026-12-18 | Nombres canónicos de rutas en español y URIs normalizadas; los aliases legacy se retiraron al confirmar que no hubo producción. | vigente | `docs/plan-transicion-rutas.md` |
| D-05 | 2026-12-18 | `config/rutas-compatibilidad.php` conserva el mapa de renombres como guardarraíl contra reaparición de nombres retirados. | vigente | `config/rutas-compatibilidad.php`, `tests/Feature/Rutas` |
| D-06 | 2026-12-19 | Acciones que modifican estado (entregar/devolver/subir calificaciones) usan `PUT` con formularios POST + `@method` y CSRF; `GET` no modifica estado. | vigente | `docs/cierre-preproduccion.md` |
| D-07 | 2026-12 | Estandarizar nomenclatura de base de datos en español, con diccionario autoritativo y migraciones reversibles por lote. | vigente | `docs/plan-estandarizacion-base-datos.md`, `docs/diccionario-datos.md` |
| D-08 | 2026-12-18 | Aprobar en bloque la propuesta semántica de vocabulario (`docs/aclaraciones-vocabulario.md`). | vigente | `docs/aclaraciones-vocabulario.md` |
| D-09 | 2026-12 | El nombre de la persona vive en `datos_generales`; se retira `users.nombre`. | vigente | `docs/diccionario-datos.md` |
| D-10 | 2026-12-19 | `cursos.solicitud_curso_id` es nullable, único y con FK `ON DELETE SET NULL`: un curso atiende como máximo una solicitud DNC y la reversión conserva ambos registros. | vigente | `docs/cierre-preproduccion.md` |
| D-11 | 2026-12 | `solicitudes_curso`: pendientes se eliminan físicamente, negadas se archivan con borrado lógico y aceptadas quedan bloqueadas. | vigente | `docs/plan-estandarizacion-base-datos.md`, `tests/Feature/Dnc` |
| D-12 | 2026-12-19 | Las cuentas inactivas pierden acceso en la siguiente petición (web y API) sin borrar datos; la recuperación de contraseña no reactiva cuentas. | vigente | `docs/cierre-preproduccion.md`, `tests/Feature/Auth/CuentaInactivaTest.php` |
| D-13 | 2026-12-19 | Verificación de correo y recuperación de contraseña reactivadas con SMTP configurable; el alta de cuentas es administrativa (registro público deshabilitado). | vigente | `routes/auth.php`, `routes/web.php`, `.env.example` |
| D-14 | 2026-12-19 | Seeders separados por entorno: `DatabaseSeeder` (base idempotente), `DemoSeeder` (solo local) y `PruebasSeeder` (solo testing), sin datos personales reales. | vigente | `database/seeders`, `tests/Feature/BaseDatos/InstalacionSeedersTest.php` |
| D-15 | 2026-12-19 | La instalación inicial exige `INITIAL_ADMIN_EMAIL` y `INITIAL_ADMIN_PASSWORD` fuera de Git; la contraseña no se sobrescribe si la cuenta ya existe. | vigente | `database/seeders/UserSeeder.php`, `README.md` |
| D-16 | 2026-12-19 | La suite corre siempre en SQLite en memoria (`phpunit.xml` fuerza la conexión) y el CI valida además MariaDB real con doble siembra idempotente. | vigente | `phpunit.xml`, `.github/workflows/validacion.yml` |
| D-17 | 2026-12-19 | La documentación operativa de la app vive en `config/operational-documentation.php` + `features/actual`; toda ruta web de negocio debe estar asociada a un proceso documentado. | vigente | `app/Http/Controllers/DocumentacionController.php`, `tests/Feature/DocumentacionTest.php` |
| D-18 | 2026-12-21 | El CI omite cambios solo documentales (`docs/**`, `redesign/**`, `*.md`, `*.xlsx`), cancela ejecuciones superadas por rama y fija extensiones PHP requeridas por el lock. | vigente | `.github/workflows/validacion.yml` |
| D-19 | 2026-12-21 | La documentación técnica del repositorio se centraliza en `docs/` (arquitectura, desarrollo, API y decisiones) además de los planes existentes. | vigente | `docs/README.md` |
| D-20 | 2026-12-21 | Retirar `laravel-lang/common` de las dependencias de desarrollo: las traducciones ya están publicadas en `lang/` y los paquetes `laravel-lang/*` fueron marcados por el ataque de cadena de suministro de mayo de 2026; Composer 2.10 los bloquea por malware. El `vendor` local se verificó sin `helpers.php` ni `autoload.files`, por lo que no hubo compromiso. | vigente | `composer.json`, `composer.lock` |
| D-21 | 2026-12-21 | Primer run remoto del workflow validado: tres jobs en verde (run `50914872762`). El run inicial falló por el bloqueo de malware de Composer sobre `laravel-lang/*`, resuelto con D-20. | vigente | `.github/workflows/validacion.yml` |

## Decisiones pendientes

| ID | Tema | Estado | Fuente |
|---|---|---|---|
| P-01 | Aplicar la migración 53 en la base destino con respaldo y autorización. | pendiente | `docs/cierre-preproduccion.md` |
| P-03 | Definir credenciales reales de correo en el entorno destino. | pendiente | `.env.example`, `docs/cierre-preproduccion.md` |
| P-04 | Identidad visual del rediseño: paleta secundaria/semántica, tipografía (Google Sans vs Figtree), familia de iconos y vocabulario UX. | pendiente | `redesign/plan-de-accion.md` |
| P-05 | Cuenta/entorno administrativo de prueba verificado para auditoría de pantallas y accesibilidad. | pendiente | `redesign/README.md` |
| P-06 | Implementar fases 1–6 del rediseño UI/UX. | pendiente | `redesign/plan-de-accion.md` |
