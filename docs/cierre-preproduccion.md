# Cierre de preproducción: rutas, base de datos y autenticación

**Corte:** 2026-12-19. **Estado:** implementación y validaciones locales completadas; cambios organizados en commits separados por lote. La base local `cad` recibió la migración 53 con autorización del usuario y coincide con el esquema limpio validado, conservando sus datos de prueba. El workflow remoto de CI se validó el 2026-12-21 (run `50914872762`, tres jobs en verde). El despliegue en otros entornos requiere aplicar la migración 53 con respaldo y autorización y configurar credenciales iniciales fuera de Git.

## Decisiones confirmadas

1. **Diplomados externos:** el módulo Diplomados conserva el tipo `Externo`: administración registra ofertas de otras instituciones para control y estadísticas institucionales. El registro individual en Capacitación externa, con evidencia y posible folio, es otro flujo. No se fusionan ni se infiere un vínculo entre ellos.
2. **Cuenta administrativa inicial:** el correo y la contraseña se configuran con `INITIAL_ADMIN_EMAIL` e `INITIAL_ADMIN_PASSWORD` fuera de Git. La siembra no cambia la contraseña de un administrador existente ni promueve silenciosamente una cuenta sin rol `admin`.
3. **DNC y curso:** una solicitud DNC se asocia como máximo a un curso y cada curso a una sola solicitud. Los registros históricos sin vínculo comprobado permanecen sin asignar; no se infieren relaciones por nombre.
4. **Cuentas inactivas:** bloquean el inicio de sesión y el uso de sesiones o tokens existentes, preservando la cuenta, su historial y el acceso a la recuperación de contraseña sin reactivarla.
5. **Seguridad:** las migraciones y seeders se validaron en bases aisladas; después, la migración 53 se aplicó a la base local `cad` de forma incremental con autorización del usuario, conservando los datos de prueba. El Excel `Listado Capacitación Docente por Academia.xlsx` continúa fuera de Git.

## Cambios por lote

### Rutas y formularios

- Las acciones de entregar, devolver y subir calificaciones usan `PUT` en `routes/web.php`; los formularios envían `POST` con `@method('PUT')` y CSRF. Las URI y nombres no cambiaron.
- `tests/Feature/BaseDatos/EstadoCalificacionesCursoHttpTest.php` comprueba que `GET` no modifica el estado y que las transiciones usan `PUT`.
- `InvariantesRutasTest` y `RenombresRutasTest` conservan la verificación de nombres, parámetros y contratos de rutas. `docs/inventario-rutas.csv` se regeneró desde las referencias literales actuales.
- La consulta de resultados de encuesta quedó disponible para la coordinación, la jefatura vigente del departamento del curso y sus instructores; la autorización se comprueba en el controlador. La participación de encuesta se contabiliza como Sí/No sin alterar la acreditación, y cada departamento conserva una sola jefatura vigente. Se añadió `SemanticaEncuestasJefaturaTest`.
- `.github/workflows/validacion.yml` ejecuta la suite SQLite, cachés y trabajos MariaDB aislados. El YAML se validó localmente y **la primera ejecución remota se completó el 2026-12-21 (run `50914872762`, commit `220ca0c`) con los tres jobs en verde**. La ejecución inicial del mismo día falló porque Composer 2.10 bloqueó `laravel-lang/*` por el reporte de malware de mayo de 2026; se retiró esa dependencia de desarrollo (ver `decisiones.md`, D-20).

### Base de datos e instalación

- La base local `cad` quedó en **53 migraciones aplicadas**: 24 tablas, 236 columnas, 70 entradas de índices y 29 claves foráneas. La migración 53 se aplicó de forma incremental con autorización del usuario; no fue necesario `migrate:fresh` y se conservaron los datos de prueba.
- En MariaDB 11.8.9 aislado se validó el **esquema limpio con 53 migraciones**: 24 tablas, 236 columnas, 70 entradas de índices y 29 claves foráneas, sin discrepancias de tipos, nulabilidad, predeterminados, orden o reglas de claves.
- `DatabaseSeeder` se ejecutó dos veces en base limpia y conservó una sola cuenta administrativa y su contraseña. `DemoSeeder` y `PruebasSeeder` se ejecutaron dos veces cada uno en bases separadas con los conteos esperados (`users=6`, `cursos=2`, `solicitudes_curso=4`, `capacitaciones_externas=4`).
- Se probó una actualización aislada desde las 52 migraciones históricas hasta la 53 conservando 2 cursos y 4 solicitudes. La copia temporal se eliminó al terminar.
- La migración `2026_12_19_000000_add_solicitud_curso_id_to_cursos.php` es reversible en SQLite y MariaDB. `down()` elimina la columna, el índice único y la clave foránea, conservando cursos y solicitudes, pero **pierde el contenido de los vínculos almacenados**; en datos reales requiere respaldo y autorización previos.
- `cursos.solicitud_curso_id` es `bigint(20) unsigned NULL`, único, con FK a `solicitudes_curso.id` y `ON DELETE SET NULL`. En MariaDB aislado se comprobaron rechazo de duplicados y de referencias inexistentes, conservación del curso con vínculo nulo al eliminar la solicitud, rollback de la 53 y reaplicación posterior.
- `CursoController::store` guarda curso, vínculo, instructores y estatus de la solicitud en una transacción con bloqueo de la solicitud; rechaza solicitudes negadas, archivadas o ya vinculadas. `SolicitarCursoController::negar` solo actualiza solicitudes pendientes.
- `config/instalacion.php`, `.env.example` y los seeders incorporan las credenciales iniciales por entorno con contraseña mínima de 12 caracteres. Las instalaciones existentes deben configurar esas variables antes de sembrar; las contraseñas actuales no se rotaron.

### Cuentas inactivas y autenticación

- `VerificarCuentaActiva` bloquea sesiones web de cuentas inactivas en la siguiente petición y se aplica como alias `cuenta.activa`; la API autenticada por Sanctum lo incluye junto con `auth:sanctum`. `LoginRequest` exige `estatus = 1`.
- La recuperación de contraseña y el bloqueo de verificación/confirmación preservan la inactividad. Los enlaces firmados, sesiones y tokens existentes no permiten acceder con la cuenta inactiva.
- `CuentaInactivaTest` y las ampliaciones de `AuthenticationTest` cubren login, sesión, token, recuperación y verificación.

## Validación final

- **Suite completa:** **219 pruebas aprobadas y 2279 aserciones**, sin fallos, en SQLite en memoria.
- **Pruebas enfocadas nuevas:** `RelacionCursoSolicitudHttpTest` (10 pruebas/51 aserciones), `CuentaInactivaTest` (4/20) y `SemanticaEncuestasJefaturaTest` (3/24).
- **Sintaxis:** `php -l` pasó en todos los archivos PHP modificados y nuevos.
- **Cachés:** `route:cache`, `route:clear`, `view:cache` y `view:clear` se validaron en el contenedor.
- **Documentación:** diccionario, auditoría y planes se conciliaron con los conteos locales y del esquema limpio (53 migraciones, 24 tablas, 236 columnas, 70 entradas de índices y 29 claves foráneas), el vínculo DNC→curso, la reversión y las reglas semánticas.
- **Higiene:** `git diff --check` pasó; el Excel de referencia continúa excluido localmente.

## Condiciones para desplegar

1. Respaldar la base destino y obtener autorización explícita antes de aplicar la 53.ª migración; valorar que un rollback posterior pierde los vínculos DNC→curso guardados.
2. Definir `INITIAL_ADMIN_EMAIL` e `INITIAL_ADMIN_PASSWORD` fuera de Git solo durante la instalación inicial, retirar la contraseña del entorno tras sembrar y ejecutar `config:clear` antes de regenerar la caché de configuración.
3. Configurar correo para verificación y recuperación de contraseña.
4. Mantener el workflow remoto en verde en cada push; el primer run validado fue el 2026-12-21 (run `50914872762`, tres jobs correctos).
