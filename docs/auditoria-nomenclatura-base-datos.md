# Auditoría de nomenclatura y diccionario de base de datos

**Corte:** 2026-12-18 (cierre de preproducción: 2026-12-19). **Estado:** diagnóstico validado contra MariaDB; renombres de datos, modelos y relaciones, archivos lógicos, verificación de correo y detalle del origen DNC “Otro” aplicados y probados. Las decisiones semánticas están aprobadas y sus validaciones se aplicaron por lotes; el cierre se registra en [cierre-preproduccion.md](cierre-preproduccion.md).

## Alcance y método

Se aplicaron las 32 migraciones originales del repositorio a una conexión SQLite **vacía en memoria**, configurada explícitamente antes de ejecutarlas, sin `migrate:fresh` ni acceso a datos de la aplicación. Resultado: **24 tablas, 237 columnas y 27 claves foráneas observables en SQLite**.

Posteriormente se conectó a la base local `cad` en **MariaDB 11.8.9** y se consultó `information_schema` en modo de solo lectura. Resultado: **24 tablas, 237 columnas, 31 claves foráneas y 32 migraciones aplicadas** en el corte inicial. Los nombres de tablas y columnas coinciden con la reconstrucción SQLite; las cuatro claves foráneas que SQLite no exponía (`solicitud_docentes.diplomado_id`, `solicitud_docentes.participante_id`, `solicitud_instructores.diplomado_id`, `solicitud_instructores.instructore_id`, hoy `instructor_id`) **sí existen en MariaDB** y fueron confirmadas con sus reglas `SET NULL`.

El [diccionario de datos MySQL](diccionario-datos.md) detalla tipos, nulabilidad, valores predeterminados, índices y claves foráneas reales. Es la fuente autoritativa del esquema; la reconstrucción SQLite se conserva como evidencia de que las migraciones generan los mismos nombres.

El análisis de dependencias es estático y no demuestra ausencia de usos dinámicos, consultas fuera del repositorio, archivos generados o integraciones. Los significados de negocio no confirmados quedan indicados como tales.

## Diccionario de datos: tablas de aplicación

Este índice contiene **todas las columnas del esquema real**, agrupadas por tabla. `id`, `created_at` y `updated_at` se listan explícitamente. Refleja el estado posterior al primer renombre (`telefono_institucional`); tipos, nulabilidad, valores predeterminados e índices están en el [diccionario de datos MySQL](diccionario-datos.md). Un significado inferido no es una definición funcional aprobada.

| Tabla actual | Propósito observado | Columnas reconstruidas |
|---|---|---|
| `users` | Cuenta y autenticación | `id`, `email`, `password`, `tipo`, `estatus`, `remember_token`, `created_at`, `updated_at` |
| `roles` | Roles | `id`, `nombre`, `created_at`, `updated_at` |
| `user_roles` | Relación entre cuenta y rol | `id`, `user_id`, `role_id`, `created_at`, `updated_at` |
| `datos_generales` | Datos personales y adscripción de cuenta | `id`, `user_id`, `departamento_id`, `nombre`, `apellido_paterno`, `apellido_materno`, `correo_alternativo`, `fecha_nacimiento`, `telefono_institucional`, `telefono`, `extension`, `nivel_estudios`, `puesto`, `horas`, `sexo`, `titulo`, `rfc`, `curp`, `created_at`, `updated_at` |
| `departamentos` | Departamentos y, opcionalmente, usuario asociado | `id`, `nombre`, `user_id`, `created_at`, `updated_at` |
| `historial_usuarios` | Historial de tipo y estatus de cuenta | `id`, `user_id`, `tipo`, `estatus`, `fecha_inicio`, `fecha_fin`, `created_at`, `updated_at` |
| `participantes` | Perfil de participante vinculado a cuenta | `id`, `user_id`, `plantel`, `horas`, `puesto`, `created_at`, `updated_at` |
| `instructores` | Perfil de instructor vinculado a cuenta | `id`, `user_id`, `cvu`, `created_at`, `updated_at` |
| `periodos` | Periodos de capacitación | `id`, `periodo`, `anio`, `trimestre`, `created_at`, `updated_at`, `archivo_fondo` |
| `cursos` | Cursos internos | `id`, `departamento_id`, `nombre`, `fecha_inicio`, `fecha_termino`, `objetivo`, `modalidad`, `lugar`, `horario`, `duracion`, `numero_registro`, `periodo_id`, `tipo`, `es_tics`, `es_tutorias`, `clase`, `limite_participantes`, `estado_calificacion`, `ficha_tecnica`, `estatus`, `created_at`, `updated_at` |
| `curso_participante` | Inscripciones y resultados de participantes en cursos | `id`, `participante_id`, `curso_id`, `acreditado`, `calificacion`, `comentarios`, `created_at`, `updated_at`, `numero_registro` |
| `curso_instructor` | Relación entre cursos e instructores | `id`, `curso_id`, `instructor_id`, `created_at`, `updated_at`, `numero_registro` |
| `solicitudes_curso` | Solicitudes de curso (antes DNC) | `id`, `user_id`, `departamento_id`, `nombre`, `prioridad`, `objetivo`, `instructor_propuesto`, `contacto_propuesto`, `num_participantes`, `origen`, `requerimientos`, `estatus`, `created_at`, `updated_at` |
| `encuestas` | Respuestas de participantes sobre cursos | `id`, `curso_id`, `participante_id`, `evento_expectativas`, `evento_objetivo`, `instructor_dudas`, `contenidos_material`, `contenidos_curso`, `condiciones_adecuadas`, `personal_organizador`, `instructor_habilidad`, `instructor_exposicion`, `instructor_aclara`, `competencias_desarrolladas`, `competencias_adquiridas`, `competencias_comprension`, `participacion`, `comentario`, `created_at`, `updated_at` |
| `capacitaciones_externas` | Registro y revisión de capacitación externa | `id`, `user_id`, `correo`, `nombre`, `apellido_paterno`, `apellido_materno`, `tipo_capacitacion`, `nombre_capacitacion`, `anio`, `organismo`, `horas`, `evidencia`, `comentario_revision`, `fecha_inicio`, `fecha_termino`, `created_at`, `updated_at`, `folio`, `estado` |
| `diplomados` | Oferta y realización de diplomados | `id`, `nombre`, `objetivo`, `tipo`, `clase`, `sede`, `responsable`, `correo_contacto`, `inicio_oferta`, `termino_oferta`, `inicio_realizacion`, `termino_realizacion`, `created_at`, `updated_at` |
| `modulos` | Módulos de diplomado | `id`, `diplomado_id`, `instructor_id`, `numero`, `nombre`, `fecha_inicio`, `fecha_termino`, `duracion`, `created_at`, `updated_at` |
| `calificacion_modulos` | Calificación de participante por módulo | `id`, `participante_id`, `modulo_id`, `diplomado_id`, `calificacion`, `created_at`, `updated_at` |
| `diplomado_participante` | Solicitud de un participante para un diplomado | `id`, `diplomado_id`, `participante_id`, `estatus`, `carta_compromiso`, `numero_registro`, `comentario_revision`, `created_at`, `updated_at` |
| `diplomado_instructor` | Solicitud de un instructor para un diplomado | `id`, `diplomado_id`, `instructor_id`, `estatus`, `carta_terminacion`, `numero_registro`, `comentario_revision`, `created_at`, `updated_at` |

### Infraestructura y framework

| Tabla | Columnas reconstruidas | Decisión preliminar |
|---|---|---|
| `migrations` | `id`, `migration`, `batch` | Conservar contrato de Laravel. |
| `password_reset_tokens` | `email`, `token`, `created_at` | Conservar contrato de Laravel. |
| `failed_jobs` | `id`, `uuid`, `connection`, `queue`, `payload`, `exception`, `failed_at` | Conservar contrato de Laravel. |
| `personal_access_tokens` | `id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at` | Conservar contrato de Sanctum. |

## Semántica y discrepancias prioritarias

1. **Aplicado:** en `capacitaciones_externas` (antes `registrocapacitacionesext`), `estado` conserva el estado de revisión (`pendiente`, `rechazado`, `validado`) y `status` se renombró a `comentario_revision`. Son conceptos distintos y no se fusionaron.
2. **Aplicado:** `cursos.fdi` y `cursos.fdf` se renombraron a `fecha_inicio` y `fecha_termino`, conservando `date NOT NULL`, valores y comportamiento; se actualizaron controladores, vistas, PDF, verificación pública, seeders y pruebas. `cursos.no_registro` se renombró a `numero_registro` (lote 5), conservando que es el número propio del curso y distinto del `numero_registro` de participantes e instructores.
3. **Aplicado:** `instructore_id` se renombró a `instructor_id` en `curso_instructor`, `modulos` y `solicitud_instructores`, con claves foráneas nuevas (`CASCADE` en el pivote, `SET NULL` en módulos y solicitudes). Las relaciones Eloquent y consultas usan el nombre nuevo. La clase `Instructore` se renombró a `Instructor` en el lote 2b, con `$table = 'instructores'` explícito para conservar la tabla física.
4. El modelo `Participante` declara `titulo` y `nivelestudios` como asignables, pero estas columnas no existen en `participantes`, ni en SQLite ni en MariaDB. `datos_generales` sí tiene `titulo` y `nivel_estudios`. No se encontraron usos actuales fuera del modelo; es un riesgo latente de asignación masiva.
5. **Resuelto:** el modelo `CursoInstructor` ya no declara `ficha_tecnica` como asignable; la columna existe en `cursos` y el flujo de carga escribe en `Curso`, no en el pivote.
6. **Resuelto:** el nombre canónico vive en `datos_generales`; `users.nombre` se retiró con un preflight que aborta si una cuenta tiene nombre sin datos generales y que copia el valor cuando los datos generales lo tienen vacío. La migración es reversible y no borra información en silencio.
7. **Aplicado:** `solicitud_docentes` y `solicitud_instructores` se renombraron a `diplomado_participante` y `diplomado_instructor`. `estatus` es el único estado (`0` pendiente, `1` negada, `2` aprobada); `status`, `user_id` y `curso_id` se retiraron por ser legado sin lecturas; `comentarios` pasó a `comentario_revision`; se agregó unicidad por diplomado + persona. La relación vigente es `diplomado_id`, no `curso_id`. Además, `diplomado_id` y la persona son `NOT NULL`: borrar un diplomado con solicitudes se bloquea (`RESTRICT`) y borrar la persona elimina sus solicitudes (`CASCADE`), de modo que el índice único ya no puede eludirse con `NULL`.
8. **Aplicado:** la capacitación externa se vincula con la cuenta mediante `user_id` (nullable, `nullOnDelete`), rellenado por coincidencia de correo. `correo` se conserva como snapshot histórico para folios y constancias ya emitidos. La consulta propia usa `user_id` y solo recurre al correo para registros heredados sin vínculo.

## Dependencias e impacto

El conteo es de **archivos con coincidencia literal**, no de usos semánticamente resueltos; puede incluir falsos positivos y excluir referencias dinámicas. Se inspeccionaron `app`, `resources`, `database/seeders`, `routes` y `tests`.

| Identificador | `app` | `resources` | seeders | Otros usos conocidos |
|---|---:|---:|---:|---|
| `instructore_id` | **Aplicado** | — | — | Renombrado a `instructor_id`; quedan referencias solo en migraciones históricas. |
| `fdi` / `fdf` | 3 / 3 | 10 / 10 | 2 / 2 | Vistas, certificados y consultas de verificación. |
| `no_registro` | **Aplicado** | — | — | Renombrado a `cursos.numero_registro`; queda solo en migraciones históricas. |
| `numero_registro` | 8 | 1 | 1 | Folios de constancias, diplomas y verificación pública; significado por tabla. |
| `registrocapacitacionesext` | **Aplicado** | — | — | Renombrada a `capacitaciones_externas`, incluido su índice; queda solo en migraciones históricas. |
| `datos_generales` | 14 | 35 | 2 | Relaciones y presentaciones de identidad; al menos un test. |
| `CursoParticipante` | **Aplicado** | — | — | Clase y tablas pivote renombradas a `curso_participante` y `curso_instructor`; quedan referencias solo en migraciones históricas. |
| `solicitud_docentes` / `solicitud_instructores` | **Aplicado** | — | — | Renombradas a `diplomado_participante` y `diplomado_instructor`; `status`, `user_id` y `curso_id` eliminados; `comentarios` → `comentario_revision`; unicidad por diplomado + persona. |

Las migraciones históricas, `database/factories`, archivos JavaScript, pruebas, documentación, formularios y consultas SQL directas requieren revisión adicional por cada renombre. El contenido de un QR o folio es un contrato externo: cambiar columnas no autoriza cambiar la URL ni el formato emitido.

## Clasificación inicial de riesgos

| Riesgo | Prioridad | Evidencia y tratamiento propuesto |
|---|---|---|
| Autorización de aliases de rutas de cursos | **Resuelto en fases 2 y 3** | La autorización se alineó en fase 2 y los aliases se retiraron en fase 3; las rutas canónicas y su protección se conservan. |
| Folios, constancias, PDFs y QR | Alta | `numero_registro`, `fecha_inicio`, `fecha_termino` e `instructor_id` participan en generación y verificación. Congelar contratos y probar flujos completos tras cada renombre. |
| Claves foráneas y diferencias entre motores | Media | **Resuelto:** el corte inicial confirmó 31 claves foráneas en MariaDB (27 observables en SQLite más las cuatro que SQLite no exponía); el esquema final con 53 migraciones tiene 29. Mantener la comparación tras cada lote. |
| Aislamiento de la suite de pruebas | **Resuelto** | El contenedor exporta `DB_CONNECTION=mysql` como variable real del proceso y Laravel la lee desde `$_SERVER` antes que desde `$_ENV`; `force="true"` no basta. `phpunit.xml` declara las variables también como `<server>` y `EntornoPruebasTest` falla si la suite deja de usar SQLite en memoria. |
| Modelos y columnas divergentes | **Resuelto** | Se retiraron `titulo`/`nivelestudios` de `Participante` y `ficha_tecnica` de `cursos_instructore`; una prueba recorre todos los modelos y exige que sus atributos asignables existan en la base. |
| Estado frente a comentario | Alta | `estado`, `estatus` y `status` no son equivalentes. En capacitación externa ya se separó `comentario_revision`; en `diplomado_participante` y `diplomado_instructor` quedó documentado `estatus` (`0` pendiente, `1` negada, `2` aprobada) y `status` se eliminó por ser legado. |
| Solicitudes huérfanas y unicidad con `NULL` | **Resuelto** | `diplomado_id` y la persona son `NOT NULL`; `RESTRICT` al borrar diplomado y `CASCADE` al borrar persona. El índice único ya protege todos los pares y la migración aborta si encuentra filas huérfanas. |
| Borrado de diplomados con historial | **Resuelto** | `diplomados.deleted_at` archiva en lugar de borrar cuando hay solicitudes, módulos o calificaciones. El borrado físico queda para diplomados sin dependencias. Los archivados conservan folios, verificación pública y constancias, y pueden restaurarse. |
| Seeders y demostración | **Resuelto** | `DatabaseSeeder` instala datos mínimos idempotentes (departamentos, periodos, roles, cuenta administrativa, datos generales, participante y rol admin) sin datos demo. `DemoSeeder` solo corre en `APP_ENV=local`; `PruebasSeeder` solo en `testing` y es determinista. Se retiraron `CursoSeeder` y `SugeridoSeeder`; `DemoSeeder` ya no usa IDs fijos de usuario. `InstalacionSeedersTest` cubre instalación limpia, idempotencia, separación y rechazo fuera de entorno. |
| Convenciones Eloquent y PSR-4 | **Resuelto en modelos y relaciones** | `Instructor`, `CursoParticipante`, `CursoInstructor`, `SolicitudCurso`, `CalificacionModulo`, `DatoGeneral`, `Encuesta`, `HistorialUsuario`, `UserRole` y `Periodo` respetan la convención; `DatoGeneral` declara `$table = 'datos_generales'`. Las relaciones usan `cursoParticipantes`, `cursoInstructores` y `datoGeneral`. La carpeta `vistas/DNC` conserva el acrónimo heredado y su referencia coincide con la ruta; no se renombra en este lote. |
| Tablas pivote e integridad | **Resuelto** | `curso_participante` y `curso_instructor` tienen índice único por par. `user_roles` conserva su nombre y ahora tiene `user_roles_user_id_role_id_unique`; la relación duplicada `User::user_roles()` se retiró en favor de `roles()`. |
| Datos personales | Alta operativa | `datos_generales` y capacitación externa incluyen identificadores y datos personales. No publicar volcados ni incluir registros reales en fixtures o logs. |

## Pendientes de validación

- **Validado:** la base local `cad` fue contrastada en MariaDB 11.8.9: 24 tablas, 237 columnas, 31 claves foráneas y 32 migraciones en el corte inicial, sin discrepancias de nombres frente a SQLite.
- Revisar de forma completa los usos reales de cada campo candidato; confirmar etiquetas de negocio y distinguir datos distintos que casualmente tengan nombres similares.
- **Resuelto:** SQLite no exponía cuatro claves foráneas añadidas por `2026_12_01_100300_add_diplomado_columns_to_solicitud_tables.php`; MariaDB las materializa correctamente con `SET NULL`. No es un defecto del esquema.
- Acordar convenciones y estrategia de migración en [plan-estandarizacion-base-datos.md](plan-estandarizacion-base-datos.md).
- **Resuelto:** la autorización de aliases de cursos se alineó en fase 2 y los aliases se retiraron en fase 3.
- **Lote 2b aplicado:** la clase `Instructore` se renombró a `Instructor` (archivo, imports, relaciones Eloquent y pruebas) y declara `$table = 'instructores'`. No se reemplazaron textos de interfaz que dicen «Instructores».
- **Lote 2e aplicado:** las clases `CalificacionModulo`, `DatoGeneral`, `Encuesta`, `HistorialUsuario`, `UserRole` y `Periodo` siguen la convención; también los seeders `UserRoleSeeder` y `UserSeeder`.
- **Relaciones en convención:** `Curso::cursoParticipantes()`, `Curso::cursoInstructores()`, `User::datoGeneral()`, `User::inscripciones()`, `Participante::solicitudesDiplomado()` e `Instructor::solicitudesDiplomado()` reemplazan los nombres heredados; `Diplomado::solicitud_instructor()` y `Diplomado::solicitudDocentes()` se retiraron por duplicar `solicitudesInstructores()` y `solicitudesParticipantes()`. Controladores y vistas actualizados; no quedan métodos de relación con nombres heredados.
- **Asignaciones de rol resueltas:** `user_roles` tiene índice único por (`user_id`, `role_id`), el alta deduplica roles y la relación duplicada `User::user_roles()` fue retirada. La migración aborta ante pares repetidos en lugar de borrarlos.
- **Nombre de cuenta resuelto:** `users.nombre` se retiró porque el nombre canónico vive en `datos_generales`. La migración aborta si una cuenta tiene nombre sin datos generales, copia el valor cuando los datos generales lo tienen vacío y es reversible. `UserFactory` y los layouts ya no dependen de la columna.
- **Capacitación externa resuelta:** `capacitaciones_externas.user_id` es nullable con `nullOnDelete` y se rellenó por correo. `correo` se conserva como snapshot histórico; la consulta propia prioriza `user_id` y solo usa el correo para registros heredados sin vínculo.
- **Entorno de pruebas resuelto:** la suite usa SQLite en memoria también cuando el contenedor exporta `DB_CONNECTION=mysql`; `EntornoPruebasTest` lo verifica para evitar que `RefreshDatabase` migre la base de desarrollo.
- **Actualización 2026-12-18:** la base local `cad` tiene 24 tablas, 235 columnas, 28 claves foráneas y 52 migraciones aplicadas tras agregar `users.email_verified_at`, `solicitudes_curso.deleted_at` y `solicitudes_curso.origen_otro`. La instalación desde cero, la idempotencia y separación de seeders, así como el escenario sintético, se cubren con `InstalacionSeedersTest`. Las decisiones semánticas quedaron aprobadas; el detalle obligatorio para “Otro” está implementado.
- **Cierre 2026-12-19:** la base local `cad` recibió la migración 53 con autorización del usuario y quedó en 24 tablas, 236 columnas, 70 entradas de índices y 29 claves foráneas, igual que el esquema limpio validado en MariaDB 11.8.9. La migración añade `cursos.solicitud_curso_id`, nullable, único y con FK `ON DELETE SET NULL`, que vincula una solicitud DNC con un solo curso. La actualización aislada desde una copia histórica de 52 migraciones conservó los datos y la reversión de la 53 conserva cursos y solicitudes pero pierde los vínculos guardados. El detalle completo está en [cierre-preproduccion.md](cierre-preproduccion.md).
