# Diccionario de datos (MySQL/MariaDB)

**Fuente:** esquema real de la base `cad` en MariaDB 11.8.9-MariaDB, actualizado el 2026-12-18. **Autoritativo** para tipos, nulabilidad, valores predeterminados, índices y claves foráneas; complementa [auditoria-nomenclatura-base-datos.md](auditoria-nomenclatura-base-datos.md).

**Alcance:** la base local `cad` conserva 24 tablas, 235 columnas, 28 claves foráneas y 52 migraciones aplicadas; no se modificó durante la revisión. El esquema limpio validado en MariaDB 11.8.9 con las 53 migraciones tiene 24 tablas, 236 columnas, 70 entradas de índices y 29 claves foráneas. La diferencia es la nueva columna `cursos.solicitud_curso_id` con su índice único y clave foránea. Estandarizaciones aplicadas: `telefono_institucional`, `cursos.fecha_inicio`/`fecha_termino`, `instructor_id`, `comentario_revision`, tabla `capacitaciones_externas`, `cursos.numero_registro`, retiro de `users.nombre` a favor de `datos_generales.nombre`, vínculo `capacitaciones_externas.user_id` con `users.id`, verificación (`users.email_verified_at`), archivo de solicitudes (`solicitudes_curso.deleted_at`), detalle obligatorio en interfaz para `origen = Otro` (`solicitudes_curso.origen_otro`) y vínculo reversible DNC→curso (`cursos.solicitud_curso_id`). Motor InnoDB, cotejación `utf8mb4_unicode_ci`.

**Lectura:** `columna:tipo` indica `NOT NULL`; `columna:tipo?` indica que admite `NULL`; `=valor` es el valor predeterminado. Los tipos son los reportados por `information_schema`, no una propuesta de diseño.

**Excepciones del framework:** las tablas y columnas de Laravel y sus paquetes (`users`, `password_reset_tokens`, `failed_jobs`, `personal_access_tokens`) se conservan sin renombrar. Las columnas de negocio añadidas a `users` se evalúan por separado.

## Identidad y organización

### `users`

- **Columnas:** `id:bigint(20) unsigned`, `email:varchar(255)`, `password:varchar(255)`, `tipo:int(11)`, `estatus:tinyint(1)`=`1`, `remember_token:varchar(100)?`, `created_at:timestamp?`, `updated_at:timestamp?`, `email_verified_at:timestamp?`
- **Índices:** UNIQUE `users_email_unique` (email)
- **Nota:** el nombre de la persona vive en `datos_generales.nombre`; `users.nombre` se retiró para evitar la duplicación. `email_verified_at` es nulo mientras la cuenta no verifica su correo mediante el enlace firmado; el alta administrativa deja la cuenta pendiente y envía la notificación de verificación. El registro público permanece deshabilitado y las altas corresponden a administración o CAD.

### `roles`

- **Columnas:** `id:bigint(20) unsigned`, `nombre:varchar(255)`, `created_at:timestamp?`, `updated_at:timestamp?`

### `user_roles`

- **Columnas:** `id:bigint(20) unsigned`, `user_id:bigint(20) unsigned`, `role_id:bigint(20) unsigned`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `role_id` → `roles.id` (DELETE CASCADE, UPDATE RESTRICT); `user_id` → `users.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `user_roles_role_id_foreign` (role_id); `user_roles_user_id_foreign` (user_id)

### `datos_generales`

- **Columnas:** `id:bigint(20) unsigned`, `user_id:bigint(20) unsigned`, `departamento_id:bigint(20) unsigned?`, `nombre:varchar(255)`, `apellido_paterno:varchar(255)?`, `apellido_materno:varchar(255)?`, `correo_alternativo:varchar(255)?`, `fecha_nacimiento:date?`, `telefono_institucional:varchar(255)?`, `telefono:varchar(255)?`, `extension:varchar(255)?`, `nivel_estudios:varchar(255)?`, `puesto:varchar(255)?`, `horas:varchar(255)?`, `sexo:varchar(255)?`, `titulo:varchar(255)?`, `rfc:varchar(255)?`, `curp:varchar(255)?`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `departamento_id` → `departamentos.id` (DELETE CASCADE, UPDATE RESTRICT); `user_id` → `users.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `datos_generales_departamento_id_foreign` (departamento_id); `datos_generales_user_id_foreign` (user_id)

### `departamentos`

- **Columnas:** `id:bigint(20) unsigned`, `nombre:varchar(255)`, `user_id:bigint(20) unsigned?`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `user_id` → `users.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `departamentos_user_id_foreign` (user_id)

### `historial_usuarios`

- **Columnas:** `id:bigint(20) unsigned`, `user_id:bigint(20) unsigned`, `tipo:tinyint(4)`, `estatus:tinyint(4)`, `fecha_inicio:date`, `fecha_fin:date?`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `user_id` → `users.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `historial_usuarios_user_id_foreign` (user_id)

### `participantes`

- **Columnas:** `id:bigint(20) unsigned`, `user_id:bigint(20) unsigned`, `plantel:varchar(255)`, `horas:varchar(255)`, `puesto:varchar(255)`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `user_id` → `users.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `participantes_user_id_foreign` (user_id)

### `instructores`

- **Columnas:** `id:bigint(20) unsigned`, `user_id:bigint(20) unsigned`, `cvu:varchar(255)?`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `user_id` → `users.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `instructores_user_id_foreign` (user_id)


## Cursos, solicitudes y encuestas

### `periodos`

- **Columnas:** `id:bigint(20) unsigned`, `periodo:varchar(255)`, `anio:int(11)`, `trimestre:int(11)`, `archivo_fondo:varchar(255)?`, `created_at:timestamp?`, `updated_at:timestamp?`

### `cursos`

- **Columnas:** `id:bigint(20) unsigned`, `departamento_id:bigint(20) unsigned`, `nombre:varchar(255)`, `fecha_inicio:date`, `fecha_termino:date`, `objetivo:varchar(255)`, `modalidad:varchar(255)`, `lugar:varchar(255)`, `horario:varchar(255)`, `duracion:int(11)`, `numero_registro:varchar(255)`, `periodo_id:bigint(20) unsigned`, `tipo:varchar(255)`, `es_tics:tinyint(1)?`, `es_tutorias:tinyint(1)?`, `clase:varchar(255)`, `limite_participantes:int(11)`, `estado_calificacion:varchar(255)`=`'0'`, `ficha_tecnica:varchar(255)?`, `estatus:tinyint(1)`=`1`, `created_at:timestamp?`, `updated_at:timestamp?`, `solicitud_curso_id:bigint(20) unsigned?`
- **Claves foráneas:** `departamento_id` → `departamentos.id` (DELETE CASCADE, UPDATE RESTRICT); `periodo_id` → `periodos.id` (DELETE CASCADE, UPDATE RESTRICT); `solicitud_curso_id` → `solicitudes_curso.id` (DELETE SET NULL, UPDATE RESTRICT)
- **Índices:** `cursos_departamento_id_foreign` (departamento_id); `cursos_periodo_id_foreign` (periodo_id); `cursos_solicitud_curso_id_foreign` (solicitud_curso_id); UNIQUE `cursos_solicitud_curso_id_unique` (solicitud_curso_id)
- **Semántica DNC:** cada curso puede atender como máximo una solicitud DNC y cada solicitud se vincula a un solo curso. El alta desde una DNC guarda el vínculo, los instructores y el estatus `2` en una transacción; se rechazan solicitudes negadas, archivadas o ya vinculadas. Los cursos históricos sin vínculo comprobado conservan `solicitud_curso_id = NULL`; no se infieren relaciones por nombre. Si se elimina la solicitud, el curso prevalece y el vínculo se anula. La reversión de la migración elimina la columna, el índice y la FK conservando cursos y solicitudes, pero pierde los vínculos guardados.

### `curso_participante`

- **Columnas:** `id:bigint(20) unsigned`, `participante_id:bigint(20) unsigned`, `curso_id:bigint(20) unsigned`, `acreditado:int(11)`=`0`, `calificacion:int(11)?`, `comentarios:varchar(255)?`, `numero_registro:varchar(255)?`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `curso_id` → `cursos.id` (DELETE CASCADE, UPDATE RESTRICT); `participante_id` → `participantes.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `curso_participante_curso_id_foreign` (curso_id); `curso_participante_participante_id_foreign` (participante_id); `curso_participante_curso_id_participante_id_unique` (curso_id, participante_id, único)

### `curso_instructor`

- **Columnas:** `id:bigint(20) unsigned`, `curso_id:bigint(20) unsigned`, `instructor_id:bigint(20) unsigned`, `created_at:timestamp?`, `updated_at:timestamp?`, `numero_registro:varchar(255)?`
- **Claves foráneas:** `curso_id` → `cursos.id` (DELETE CASCADE, UPDATE RESTRICT); `instructor_id` → `instructores.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `curso_instructor_curso_id_foreign` (curso_id); `curso_instructor_instructor_id_foreign` (instructor_id); `curso_instructor_curso_id_instructor_id_unique` (curso_id, instructor_id, único)

### `solicitudes_curso`

- **Columnas:** `id:bigint(20) unsigned`, `user_id:bigint(20) unsigned`, `departamento_id:bigint(20) unsigned`, `nombre:varchar(255)`, `prioridad:varchar(255)`, `objetivo:varchar(255)`, `instructor_propuesto:varchar(255)`, `contacto_propuesto:varchar(255)`, `num_participantes:int(11)`, `origen:text`, `origen_otro:varchar(255)?`, `requerimientos:text`, `estatus:int(11)`=`0`, `created_at:timestamp?`, `updated_at:timestamp?`, `deleted_at:timestamp?`
- **Claves foráneas:** `departamento_id` → `departamentos.id` (DELETE CASCADE, UPDATE RESTRICT); `user_id` → `users.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `solicitudes_curso_departamento_id_foreign` (departamento_id); `solicitudes_curso_user_id_foreign` (user_id)
- **Semántica DNC:** la Detección de Necesidades de Capacitación es el instrumento; cada fila es una solicitud individual que registra una jefatura de departamento. `estatus` usa `0 = Pendiente`, `1 = Negada`, `2 = Aceptada/atendida al asociar un curso`. Solo una solicitud pendiente puede negarse o convertirse en curso; una solicitud aceptada conserva su vínculo único con el curso en `cursos.solicitud_curso_id`.
- **Origen:** el catálogo aprobado se documenta en [aclaraciones-vocabulario.md](aclaraciones-vocabulario.md). Si `origen = Otro`, la interfaz exige detalle en `origen_otro`; la columna queda nullable para conservar registros históricos anteriores.
- **Archivo lógico:** una solicitud pendiente propia se elimina físicamente; una negada propia se archiva con `deleted_at` y se oculta de los listados activos conservando su registro; una aceptada no se puede eliminar ni archivar. La operación valida la propiedad y conserva `Ver detalles` en todos los estatus.

### `encuestas`

- **Columnas:** `id:bigint(20) unsigned`, `curso_id:bigint(20) unsigned`, `participante_id:bigint(20) unsigned`, `evento_expectativas:int(11)`, `evento_objetivo:int(11)`, `instructor_dudas:int(11)`, `contenidos_material:int(11)`, `contenidos_curso:int(11)`, `condiciones_adecuadas:int(11)`, `personal_organizador:int(11)`, `instructor_habilidad:int(11)`, `instructor_exposicion:int(11)`, `instructor_aclara:int(11)`, `competencias_desarrolladas:int(11)`, `competencias_adquiridas:int(11)`, `competencias_comprension:int(11)`, `participacion:tinyint(1)`, `comentario:text?`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `curso_id` → `cursos.id` (DELETE CASCADE, UPDATE RESTRICT); `participante_id` → `participantes.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `encuestas_curso_id_foreign` (curso_id); `encuestas_participante_id_foreign` (participante_id)
- **Semántica:** `participacion` es una respuesta Sí (`1`) / No (`0`) de la encuesta y no una medida de acreditación; los resultados se autorizan para coordinación, la jefatura vigente del departamento del curso y sus instructores.

### `capacitaciones_externas`

- **Columnas:** `id:bigint(20) unsigned`, `user_id:bigint(20) unsigned?`, `correo:varchar(255)`, `nombre:varchar(255)`, `apellido_paterno:varchar(255)`, `apellido_materno:varchar(255)?`, `tipo_capacitacion:varchar(255)`, `nombre_capacitacion:varchar(255)`, `anio:year(4)`, `organismo:varchar(255)`, `horas:int(11)`, `evidencia:varchar(255)`, `comentario_revision:varchar(255)?`, `fecha_inicio:date`, `fecha_termino:date`, `created_at:timestamp?`, `updated_at:timestamp?`, `folio:varchar(255)?`, `estado:varchar(20)`=`'pendiente'`
- **Índices:** `capacitaciones_externas_estado_index` (estado); `capacitaciones_externas_user_id_foreign` (user_id)
- **Claves foráneas:** `user_id` → `users.id` (DELETE SET NULL, UPDATE RESTRICT)
- **Nota:** `correo` se conserva como snapshot histórico; los registros nuevos se vinculan por `user_id` y los históricos sin vínculo se resuelven por correo. Esta tabla registra capacitación externa (incluido curso o diplomado externo) y usa `folio`; no se confunde con `numero_registro` requerido para cursos internos.


## Diplomados y módulos

### `diplomados`

- **Columnas:** `id:bigint(20) unsigned`, `nombre:varchar(255)`, `objetivo:varchar(255)`, `tipo:varchar(255)`, `clase:varchar(255)`, `sede:varchar(255)`, `responsable:varchar(255)`, `correo_contacto:varchar(255)`, `inicio_oferta:date`, `termino_oferta:date`, `inicio_realizacion:date`, `termino_realizacion:date`, `created_at:timestamp?`, `updated_at:timestamp?`, `deleted_at:timestamp?`
- **Archivo lógico:** `deleted_at` distingue los diplomados archivados. El borrado físico solo se permite cuando no hay solicitudes, módulos ni calificaciones; si existen, el diplomado se archiva para conservar su historial, sus folios y la verificación pública.

### `modulos`

- **Columnas:** `id:bigint(20) unsigned`, `diplomado_id:bigint(20) unsigned`, `instructor_id:bigint(20) unsigned?`, `numero:int(10) unsigned`, `nombre:varchar(255)`, `fecha_inicio:date`, `fecha_termino:date`, `duracion:int(10) unsigned?`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `diplomado_id` → `diplomados.id` (DELETE CASCADE, UPDATE RESTRICT); `instructor_id` → `instructores.id` (DELETE SET NULL, UPDATE RESTRICT)
- **Índices:** UNIQUE `modulos_diplomado_id_numero_unique` (diplomado_id, numero); `modulos_instructor_id_foreign` (instructor_id)

### `calificacion_modulos`

- **Columnas:** `id:bigint(20) unsigned`, `participante_id:bigint(20) unsigned`, `modulo_id:bigint(20) unsigned`, `diplomado_id:bigint(20) unsigned`, `calificacion:decimal(5,2)?`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `diplomado_id` → `diplomados.id` (DELETE CASCADE, UPDATE RESTRICT); `modulo_id` → `modulos.id` (DELETE CASCADE, UPDATE RESTRICT); `participante_id` → `participantes.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `calificacion_modulos_diplomado_id_foreign` (diplomado_id); `calificacion_modulos_modulo_id_foreign` (modulo_id); UNIQUE `calificacion_modulos_participante_id_modulo_id_unique` (participante_id, modulo_id)

### `diplomado_participante`

- **Columnas:** `id:bigint(20) unsigned`, `diplomado_id:bigint(20) unsigned`, `participante_id:bigint(20) unsigned`, `estatus:tinyint(3) unsigned`=`0`, `carta_compromiso:varchar(255)?`, `numero_registro:varchar(255)?`, `comentario_revision:text?`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `diplomado_id` → `diplomados.id` (DELETE RESTRICT, UPDATE RESTRICT); `participante_id` → `participantes.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `diplomado_participante_diplomado_id_foreign` (diplomado_id); `diplomado_participante_participante_id_foreign` (participante_id); UNIQUE `diplomado_participante_diplomado_id_participante_id_unique` (diplomado_id, participante_id)

### `diplomado_instructor`

- **Columnas:** `id:bigint(20) unsigned`, `diplomado_id:bigint(20) unsigned`, `instructor_id:bigint(20) unsigned`, `estatus:tinyint(3) unsigned`=`0`, `carta_terminacion:varchar(255)?`, `numero_registro:varchar(255)?`, `comentario_revision:text?`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Claves foráneas:** `diplomado_id` → `diplomados.id` (DELETE RESTRICT, UPDATE RESTRICT); `instructor_id` → `instructores.id` (DELETE CASCADE, UPDATE RESTRICT)
- **Índices:** `diplomado_instructor_diplomado_id_foreign` (diplomado_id); `diplomado_instructor_instructor_id_foreign` (instructor_id); UNIQUE `diplomado_instructor_diplomado_id_instructor_id_unique` (diplomado_id, instructor_id)


## Infraestructura y framework

### `migrations`

- **Columnas:** `id:int(10) unsigned`, `migration:varchar(255)`, `batch:int(11)`

### `password_reset_tokens`

- **Columnas:** `email:varchar(255)`, `token:varchar(255)`, `created_at:timestamp?`

### `failed_jobs`

- **Columnas:** `id:bigint(20) unsigned`, `uuid:varchar(255)`, `connection:text`, `queue:text`, `payload:longtext`, `exception:longtext`, `failed_at:timestamp`=`current_timestamp()`
- **Índices:** UNIQUE `failed_jobs_uuid_unique` (uuid)

### `personal_access_tokens`

- **Columnas:** `id:bigint(20) unsigned`, `tokenable_type:varchar(255)`, `tokenable_id:bigint(20) unsigned`, `name:varchar(255)`, `token:varchar(64)`, `abilities:text?`, `last_used_at:timestamp?`, `expires_at:timestamp?`, `created_at:timestamp?`, `updated_at:timestamp?`
- **Índices:** `personal_access_tokens_tokenable_type_tokenable_id_index` (tokenable_type, tokenable_id); UNIQUE `personal_access_tokens_token_unique` (token)


## Observaciones del esquema

- `users.tipo` es `NOT NULL` y no tiene valor predeterminado: todo alta de usuario debe proporcionarlo; el catálogo oficial es `1 = Docente`, `2 = Administrativo`, `3 = Otro`.
- `capacitaciones_externas` distingue `estado` (revisión, `varchar(20)`, predeterminado `pendiente`) de `comentario_revision` (texto libre, nullable). No deben fusionarse.
- `cursos.numero_registro` es el número propio del curso (`varchar(255) NOT NULL`); es distinto del `numero_registro` de participantes e instructores en las tablas de relación.
- `cursos.estado_calificacion` es `varchar(255)` con predeterminado `'0'`: representa el catálogo `0 = sin calificar/devuelta`, `1 = cargadas por instructor`, `2 = entregadas a participantes`. Se mantiene el tipo físico en esta fase.
- `datos_generales.horas`, `participantes.horas` y `cursos.duracion` usan tipos distintos (`varchar` frente a `int`) para una noción parecida. No son equivalentes automáticamente. `cursos.duracion` está acotada por validación a enteros de 1 a 500 horas desde el 2026-12-08; las otras dos columnas siguen pendientes de decisión.
- `curso_instructor`, `modulos` y `diplomado_instructor` usan `instructor_id` con claves foráneas renombradas (`CASCADE` en el pivote, `SET NULL` en módulos y solicitudes). La clase PHP `Instructor` declara `$table = 'instructores'`; el nombre físico de la tabla no cambia. Las tablas pivote se llaman `curso_participante` y `curso_instructor` desde el 2026-12-08.
- `curso_participante` y `curso_instructor` tienen un índice único por par (`curso_id` + participante o instructor) desde el 2026-12-08: un participante o instructor no puede repetirse en el mismo curso, pero sí puede estar en cursos distintos aunque compartan nombre, porque el `numero_registro` y el periodo cambian. La validación HTTP de inscripción también rechaza la segunda solicitud con un mensaje explícito.
- La tabla `dncs` se renombró a `solicitudes_curso` y el modelo `dnc` a `SolicitudCurso` el 2026-12-08. Las rutas siguen siendo `solicitudes.*`; los alias legacy se retiraron en la fase 3 de rutas.
- `cursos.fecha_inicio` y `fecha_termino` son `date NOT NULL`; sustituyeron a `fdi`/`fdf` el 2026-12-07 conservando valores y tipo.
- `diplomado_participante` y `diplomado_instructor` se llamaban `solicitud_docentes` y `solicitud_instructores` hasta el 2026-12-08. Conservan `estatus` como único estado (`0` pendiente, `1` negada, `2` aprobada) y usan `comentario_revision` para observaciones de revisión. Se retiraron `status`, `user_id` y `curso_id` por ser legado sin lecturas, y se agregó un índice único por (`diplomado_id` + persona), de modo que una persona no puede repetirse en el mismo diplomado pero sí solicitar otro.
- `diplomado_participante` y `diplomado_instructor` exigen `diplomado_id` y persona (`NOT NULL`) desde el 2026-12-08. El borrado físico de un diplomado con solicitudes se bloquea (`RESTRICT`) y borrar un participante o instructor elimina sus solicitudes (`CASCADE`). Así el índice único no puede eludirse con `NULL` y no quedan solicitudes huérfanas. La migración aborta si encuentra filas huérfanas antes de aplicar el cambio.
- `diplomados` usa archivo lógico (`deleted_at`) desde el 2026-12-08. Al “eliminar” un diplomado, la aplicación lo archiva si tiene solicitudes, módulos o calificaciones; solo hace borrado físico cuando no tiene dependencias. Los archivados se ocultan de la gestión activa, pero conservan sus folios, su verificación pública, sus constancias y pueden restaurarse. La generación de constancias y la numeración anual incluyen a los archivados para no alterar folios ya emitidos.
- `users.email_verified_at` se agregó el 2026-12-18. La verificación de correo y la recuperación de contraseña por enlace están habilitadas; las cuentas creadas por administración o CAD quedan pendientes de verificación y reciben la notificación correspondiente. El registro público sigue deshabilitado.
- `solicitudes_curso.deleted_at` se agregó el 2026-12-18 para archivar solicitudes negadas sin perder su historial. Las pendientes propias se eliminan físicamente y las aceptadas quedan bloqueadas. Los listados activos omiten las archivadas. La migración es reversible y no borra datos al revertirse.
- `cursos.solicitud_curso_id` se agregó el 2026-12-19 mediante `2026_12_19_000000_add_solicitud_curso_id_to_cursos.php`, validada en MariaDB aislada y pendiente aún en la base local `cad`. Su reversión es estructuralmente segura para cursos y solicitudes, pero pierde los vínculos guardados; requiere respaldo y autorización antes de ejecutarse en datos reales.
- La jefatura vigente de un departamento es la cuenta referida por `departamentos.user_id`. La validación impide asignar una misma persona como jefatura de dos departamentos y conserva una sola jefatura por departamento; los resultados de encuesta de un curso se limitan a la jefatura de su departamento, además de coordinación e instructores.
- Los significados aprobados de `tipo`, `clase`, `estatus`, `estado`, los identificadores y `origen` están en [`aclaraciones-vocabulario.md`](aclaraciones-vocabulario.md). Los formularios de cursos/diplomados validan sus catálogos; los controladores protegen las transiciones DNC, diplomados, capacitación externa y calificaciones descritas en el plan. No se modifican valores históricos por inferencia.
