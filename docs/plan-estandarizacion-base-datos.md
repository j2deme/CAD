# Plan propuesto de estandarización de nomenclatura de base de datos

> **Cierre de preproducción:** el estado final, las decisiones del 19 de diciembre, la validación del vínculo DNC→curso y las condiciones de despliegue se documentan en [cierre-preproduccion.md](cierre-preproduccion.md).

**Estado:** estrategia general aprobada; veintitrés cambios aplicados y validados, incluidos los renombres de datos en SQLite y MariaDB, la normalización de modelos, archivos lógicos, verificación de correo, seeders separados con escenarios realistas, el detalle obligatorio para el origen DNC “Otro” y las validaciones semánticas. El cierre del 2026-12-19 añade el vínculo reversible DNC→curso, el bloqueo de cuentas inactivas y la validación aislada del esquema completo. La propuesta en bloque de [aclaraciones-vocabulario.md](aclaraciones-vocabulario.md) fue aprobada el 2026-12-18; se continúa por proceso.

**Línea base:** [auditoria-nomenclatura-base-datos.md](auditoria-nomenclatura-base-datos.md) y [diccionario de datos MySQL](diccionario-datos.md).

**Contexto:** la aplicación aún no está en producción. La ausencia de datos históricos relevantes no autoriza borrar automáticamente la base local ni presupone que cualquier campo pueda eliminarse.

**Decisiones acordadas:** migraciones versionadas que preservan los datos locales; nomenclatura propia en español; conservación de las convenciones y contratos del framework y sus paquetes. No se renombrarán tablas ni columnas base de Laravel por estética; cualquier excepción requiere análisis explícito de efectos, pruebas y aprobación. Los campos de negocio añadidos a tablas del framework se evalúan individualmente, sin presuponer que deban cambiarse.

## Objetivo y límites

Homogeneizar progresivamente nombres físicos y código asociado, manteniendo las reglas funcionales, relaciones, autorización, formato de folios y URLs públicas de verificación. Separar **renombre**, **corrección de errores**, **cambio de tipo/restricción** y **rediseño del dominio**: no son intercambiables y cada uno necesita evidencia y aceptación propia.

El inventario inicial se contrastó con la base local `cad` en MariaDB 11.8.9: coincidían 24 tablas, 237 columnas y los nombres; MariaDB confirmaba 31 claves foráneas. Tras los lotes aplicados al 2026-12-18, la base local tiene 24 tablas, 235 columnas, 28 claves foráneas y 52 migraciones aplicadas. El 2026-12-19 se aplicó la migración 53 con autorización del usuario, quedando en 24 tablas, 236 columnas, 70 entradas de índices y 29 claves foráneas. La base local no contenía datos de negocio al momento del corte inicial. No se debe ejecutar `migrate:fresh`, borrar datos ni reescribir migraciones ya aplicadas sin una decisión explícita y un entorno identificado.

## Convenciones propuestas

Pendientes de acuerdo; ejemplos, no nombres definitivos:

1. Tablas propias: minúsculas ASCII, `snake_case`, sustantivos en plural y español claro. Tablas/columnas de Laravel o Sanctum se mantienen en inglés cuando forman parte de su contrato (`users`, `password_reset_tokens`, etc.).
2. Columnas propias: `snake_case`, sin abreviaturas innecesarias; usar un único término acordado por concepto, no simplemente traducir por estética.
3. Claves foráneas: entidad singular + `_id`; por ejemplo `instructor_id` para `instructores.id`. Los cambios incluyen restricciones, índices, relaciones y consultas.
4. Fechas: `fecha_inicio`, `fecha_termino` u otro nombre explícito de dominio; distinguir fecha de fecha-hora. No transformar tipos durante un renombre sin decisión separada.
5. Estados: un nombre de campo y catálogo de valores explícito por concepto; distinguir estado, resultado, comentario y folio. No convertir `status`/`estatus` indiscriminadamente.
6. Modelos PHP: nombres de clase singulares en PascalCase, archivos con la misma capitalización y relaciones con nombres consistentes; configurar `$table`, claves y relaciones cuando el inflector de Laravel no represente el español.
7. Tablas de relación: nombres explícitos, acordados por dominio; para pivotes con atributos propios considerar si son entidades como `inscripciones` antes de renombrarlas. No suponer que un pivote es descartable.
8. IDs, timestamps y contratos estándar del framework se conservan; no alterar URIs de QR ni valores de folios impresos.

## Mapa inicial de candidatos

Los destinos son **propuestas sujetas a aprobación**, no instrucciones para reemplazar texto en bloque.

| Origen | Candidato | Riesgo | Observaciones |
|---|---|---|---|
| `registrocapacitacionesext` | `capacitaciones_externas` | **Aplicado** | Tabla e índice `capacitaciones_externas_estado_index`; modelo, seeders, pruebas y migración actualizados. |
| `registrocapacitacionesext.status` | `comentario_revision` | **Aplicado** | Renombre validado; `estado` conserva el estado de revisión. |
| `cursos.fdi` / `cursos.fdf` | `fecha_inicio` / `fecha_termino` | **Aplicado** | Renombre validado en SQLite y MariaDB; controladores, vistas, PDF, verificación, seeders y pruebas actualizados. |
| `cursos.no_registro` | `numero_registro` | **Aplicado** | Conserva `varchar(255) NOT NULL`; es el número propio del curso. Se agregó validación HTTP de alta y edición. |
| `instructore_id` en tres tablas | `instructor_id` | **Aplicado (2a)** | Columnas, claves foráneas, relaciones y consultas actualizadas. La clase se renombró en 2b. |
| `Instructore` | `Instructor` | **Aplicado (2b)** | Clase/archivo, imports, relaciones Eloquent y pruebas; `$table = 'instructores'` mantiene la tabla física. |
| `cursos_participantes` / `cursos_instructores` | `curso_participante` / `curso_instructor` | **Aplicado** | Clases `CursoParticipante` y `CursoInstructor`; tablas, índices y claves foráneas renombrados con migración reversible, más índice único por par. |
| `dnc` y `dncs` | `SolicitudCurso` / `solicitudes_curso` | **Aplicado** | Clase, archivo, tabla, índices y claves foráneas renombrados con migración reversible; rutas canónicas y legacy sin cambios. |
| `solicitud_docentes` / `solicitud_instructores` | `diplomado_participante` / `diplomado_instructor` | **Aplicado** | Clases `DiplomadoParticipante` y `DiplomadoInstructor`; se retiraron `status`, `user_id` y `curso_id`, `comentarios` pasó a `comentario_revision` y se agregó unicidad por diplomado + persona. |
| `datos_generales.tel_institucional` | `telefono_institucional` | **Aplicado** | Renombre validado en SQLite y MariaDB, con reversión y conservación de valores. |
| `users`, `email`, `password`, `user_id` | Conservar inicialmente | Medio | Evitar romper las convenciones del framework; revisar excepciones de aplicación caso por caso. |

## Fases de trabajo

### 0. Seguridad y línea base

- **Hecho:** la autorización de los aliases legacy se alineó con su ruta vigente en la fase 2 y los aliases se retiraron en la fase 3; los guardarraíles de rutas impiden reintroducirlos. Revisar colisiones de rutas estáticas/dinámicas y binding antes de cualquier lote futuro de rutas.
- **Hecho:** acceso de solo lectura al catálogo local contrastado con las migraciones; 24 tablas, 237 columnas, 31 claves foráneas y 32 migraciones aplicadas en el corte inicial. Sin diferencias de nombres.
- **Hecho:** la base local `cad` no contenía datos de negocio (solo `migrations`). Aun así, cualquier reconstrucción destructiva sigue requiriendo autorización explícita.
- Fijar pruebas de flujos críticos y el resultado actual de la suite completa, documentando las pruebas Auth/Profile heredadas que ya fallan. Verificar `route:cache` sin asumir que una suite de rutas cubre reglas de acceso.

### 1. Diccionario y decisiones

- **Hecho parcial:** diccionario con tipos, nulabilidad, predeterminados, claves e índices reales en [diccionario-datos.md](diccionario-datos.md). Falta asignar propietario funcional y dominio permitido por columna de negocio.
- Establecer los nombres definitivos y el mapa antiguo → nuevo, por tabla y columna; clasificar convenciones de framework y excepciones.
- **Hecho:** atributos de modelo ausentes verificados también en MariaDB: `Participante.titulo`, `Participante.nivelestudios` y `cursos_instructore.ficha_tecnica`. No se usan fuera del modelo; corregir sin presuponer columnas nuevas.
- Completar el inventario de referencias por candidato, incluidos SQL, validaciones, relaciones, seeders, vistas/PDF, pruebas, formularios y documentación.

### 2. Implementación por lotes

Orden sugerido, ajustable por dependencias: 2a) capacitación externa; 2b) fechas de cursos; 2c) instructores y claves foráneas; 2d) DNC y diplomados; 2e) resto de modelos/relaciones. **2e aplicado:** clases y archivos de modelos y seeders, y nombres de métodos de relación completados en el decimosexto cambio. Ningún lote se ejecuta sin aprobación de destinos y estrategia.

Por cada lote:

1. Definir escenarios de aceptación y pruebas de regresión antes de cambiar implementación, con datos ficticios aislados.
2. Crear migraciones versionadas adecuadas al motor y a la estrategia aprobada. No modificar la historia aplicada ni destruir la base automáticamente.
3. Actualizar conjuntamente modelos, relaciones, consultas, reglas `exists`/`unique`, controladores, vistas, JS, seeders/factories, pruebas y documentación afectada. Mantener el comportamiento de rutas y roles.
4. Comprobar columnas, claves, índices, `nullable` y valores predeterminados en SQLite y MySQL/MariaDB. Asegurar que un modelo/relación Eloquent apunte a la entidad correcta.
5. Probar datos de demostración aislados, PDFs, folios y verificación pública si el lote los afecta; no cambiar su contenido ni formato sin aprobación.
6. Ejecutar pruebas de módulo, suite de rutas, escaneo de identificadores antiguos y validación de caché de rutas. Revisar resultados antes de cerrar y registrar evidencia.

### 3. Cierre y guardarraíles

- Comparar el esquema resultante con el diccionario y la matriz aprobada; no deben quedar renombres parciales ni referencias antiguas sin justificación.
- Comprobar instalación desde cero y actualización desde una copia aislada de la línea base, según la estrategia acordada. Probar rollback cuando el motor y la operación lo permitan; documentar operaciones irreversibles.
- Incorporar reglas de revisión y pruebas para convenciones propias, con excepciones de framework declaradas.
- Registrar limitaciones y resultados de pruebas de seguridad, certificados, seeders y motor destino. No afirmar compatibilidad MySQL basándose solo en SQLite.

## Decisiones necesarias antes de implementar

1. **Estrategia de esquema — acordada:** migraciones versionadas que preservan los datos locales; no se autoriza una reconstrucción destructiva.
2. **Idioma y excepciones — acordados:** nombres de dominio en español; conservar las tablas, columnas y convenciones base de Laravel y sus paquetes. Una excepción requiere aprobación y validación de sus efectos.
3. **Vocabulario de dominio — aprobado:** los nombres, valores y transiciones están en `aclaraciones-vocabulario.md` (sección 0). Las primeras validaciones de catálogos y transiciones DNC, cursos, diplomados y capacitación externa ya se aplicaron; cada proceso restante se implementa en un lote con pruebas.
4. **Prioridad — acordada:** la estandarización controlada de la base de datos se completó en sus lotes aprobados. Los guardarraíles de rutas están en vigor tras el retiro de aliases de la fase 3; cualquier corrección de autorización o binding se trata en un lote de negocio separado antes de publicar.

## Primer cambio de negocio

Aprobado por el usuario: `datos_generales.tel_institucional` → `telefono_institucional`, conservando valores, tipo y carácter opcional, sin modificar pantallas ni reglas. Se agregó la migración `2026_12_07_000000_rename_tel_institucional_in_datos_generales_table.php` y se actualizó el atributo asignable de `Datos_generale`.

Validación realizada:

1. **SQLite aislada:** `tests/Feature/BaseDatos/TelefonoInstitucionalTest.php` comprueba avance, reversión, valor y `null`; la cadena completa de migraciones también se ejecutó en memoria.
2. **MariaDB aislada:** se creó una base temporal, se ejecutaron las 33 migraciones desde cero, se insertaron datos de prueba, se aplicó el renombre y se revirtió. Se conservaron `varchar(255)`, nulabilidad, default y valores (`555-0101` y `NULL`). La base temporal se eliminó al finalizar.
3. **Base local:** respaldo de esquema en `/tmp/opencode/cad-schema-before-telefono.sql`, migración aplicada a `cad` (33 migraciones) y verificación de la columna final. La suite de base de datos y rutas pasó con 29 pruebas y 965 aserciones.

**Hallazgo de validación:** `users.tipo` es `NOT NULL` sin valor predeterminado; toda alta de usuario debe proporcionarlo. Los modelos `Participante` (`titulo`, `nivelestudios`) y `cursos_instructore` (`ficha_tecnica`) declaraban columnas inexistentes; se retiraron de `$fillable` y una prueba recorre todos los modelos para impedir nuevas divergencias.

## Segundo cambio de negocio

Aprobado por el usuario: `cursos.fdi` → `fecha_inicio` y `cursos.fdf` → `fecha_termino`, conservando `date NOT NULL`, valores y reglas. Se agregó la migración `2026_12_07_000100_rename_fdi_fdf_in_cursos_table.php` (dos operaciones separadas para mantener compatibilidad con SQLite) y se actualizaron modelo, controlador de cursos, verificación pública, vistas, PDF, seeders y pruebas.

Validación realizada:

1. **SQLite aislada:** `FechasCursoTest` comprueba avance, reversión y conservación de fechas; `FechasCursoHttpTest` abre el listado, la ficha del curso y genera el PDF con las columnas nuevas.
2. **MariaDB aislada:** instalación desde cero (34 migraciones), renombre con datos y reversión; se conservaron `date`, `NOT NULL` y los valores `2026-01-12`/`2026-01-16`.
3. **Base local:** respaldo de esquema en `/tmp/opencode/cad-schema-before-fechas.sql`, migración aplicada a `cad` y verificación de columnas. `route:cache` y `route:clear` funcionan.
4. **Suite:** 34 pruebas y 997 aserciones aprobadas en base de datos y rutas.

## Tercer cambio de negocio (lote 2a)

Aprobado por el usuario: `instructore_id` → `instructor_id` en `cursos_instructores`, `modulos` y `solicitud_instructores`, conservando la clase `Instructore` para el lote 2b. Se agregó la migración `2026_12_07_000200_rename_instructore_id_to_instructor_id.php`, que también renombra las claves foráneas para evitar nombres obsoletos (`CASCADE` en el pivote, `SET NULL` en módulos y solicitudes). Se actualizaron modelos, relaciones Eloquent, controladores, seeder y vista de módulos.

Validación realizada:

1. **SQLite aislada:** `InstructorIdTest` comprueba renombre, reversión, valores y que las relaciones apunten a `instructor_id`; `InstructorIdHttpTest` abre el listado de cursos del instructor y la edición de módulo con el instructor asociado.
2. **MariaDB aislada:** instalación desde cero (35 migraciones), renombre y reversión. Se verificaron nombres y reglas de las claves foráneas nuevas, además de `CASCADE` y `SET NULL` al borrar un instructor.
3. **Base local:** respaldo en `/tmp/opencode/cad-schema-before-instructor-id.sql`, migración aplicada a `cad` y verificación de columnas y claves foráneas.
4. **Suite:** 39 pruebas y 1029 aserciones aprobadas en base de datos y rutas.

## Cuarto cambio de negocio (lote 3)

Aprobado por el usuario: `registrocapacitacionesext.status` → `comentario_revision`, conservando `varchar(255) NULL`, valores y la columna `estado` como estado de revisión. Se agregó la migración `2026_12_07_000300_rename_status_to_comentario_revision.php` y se actualizaron modelo, controlador de capacitación externa, vista de revisión y seeder de demostración. No participa en PDF, QR ni verificación pública.

Validación realizada:

1. **SQLite aislada:** `ComentarioRevisionTest` comprueba renombre, reversión, valores, nulos y `$fillable`; `ComentarioRevisionHttpTest` guarda un comentario y rechaza una capacitación conservando el comentario y limpiando el folio.
2. **MariaDB aislada:** instalación desde cero (36 migraciones), renombre y reversión con valores y nulos. Se conservaron `varchar(255)`, nulabilidad y valor predeterminado.
3. **Base local:** respaldo en `/tmp/opencode/cad-schema-before-comentario.sql`, migración aplicada a `cad` y verificación de la columna nueva.
4. **Suite:** 43 pruebas y 1049 aserciones aprobadas en base de datos y rutas.

## Quinto cambio de negocio (lote 4)

Aprobado por el usuario: renombrar la tabla `registrocapacitacionesext` → `capacitaciones_externas` y su índice `registrocapacitacionesext_estado_index` → `capacitaciones_externas_estado_index`. Se agregó la migración `2026_12_07_000400_rename_registrocapacitacionesext_to_capacitaciones_externas.php`; el renombre de índice se resuelve por motor (`RENAME INDEX` en MariaDB, recreación en SQLite). Se actualizaron modelo, seeder y pruebas.

Validación realizada:

1. **SQLite aislada:** `CapacitacionesExternasTest` comprueba tabla, datos, índice y reversión; las pruebas HTTP del lote anterior siguen operando sobre el nombre nuevo.
2. **MariaDB aislada:** instalación desde cero (37 migraciones), renombre y reversión de tabla, datos e índice, sin claves foráneas afectadas.
3. **Base local:** respaldo en `/tmp/opencode/cad-schema-before-capacitaciones.sql`, migración aplicada a `cad` y verificación de tabla e índice.
4. **Suite:** 45 pruebas y 1066 aserciones aprobadas en base de datos y rutas.

## Sexto cambio de negocio (lote 5)

Aprobado por el usuario: `cursos.no_registro` → `cursos.numero_registro`, conservando `varchar(255) NOT NULL`, valores y su significado como número propio del curso. Se agregó la migración `2026_12_07_000500_rename_no_registro_to_numero_registro_in_cursos_table.php` y se actualizaron modelo, controlador de cursos, formularios, seeders y pruebas.

Validación realizada:

1. **SQLite aislada:** `NumeroRegistroCursoTest` comprueba renombre, valor y reversión; `NumeroRegistroCursoHttpTest` crea y actualiza un curso por HTTP, y confirma el listado.
2. **MariaDB aislada:** instalación desde cero (38 migraciones), renombre y reversión; se conservaron `varchar(255)` y `NOT NULL`.
3. **Base local:** respaldo en `/tmp/opencode/cad-schema-before-numero-registro.sql`, migración aplicada a `cad` y verificación de la columna nueva.
4. **Suite:** 49 pruebas y 1085 aserciones aprobadas en base de datos y rutas.

**Hallazgo adicional (resuelto el 2026-12-08):** `CursoController::store` validaba `duracion` como entero y `update` como cadena, con `min`/`max` aplicados a la longitud del texto. Se unificaron ambas acciones en `required|integer|min:1|max:500`, rango acordado para cursos y diplomados de hasta 500 horas. Los formularios de alta y edición usan `type="number"` con los mismos límites. `DuracionCursoHttpTest` cubre alta, edición, límite 500 y rechazo de ceros, valores superiores y texto no numérico.

**Lote 2b aplicado:** la clase `Instructore` se renombró a `Instructor` en archivo, imports, relaciones Eloquent y pruebas; el modelo declara `$table = 'instructores'` para no alterar la tabla física ni la base de datos. Los textos de interfaz que dicen «Instructores» no se tocaron y la suite de base de datos y rutas sigue en verde.

## Séptimo cambio de negocio (modelos de relación)

Aprobado por el usuario: renombrar las clases `cursos_participante` → `CursoParticipante` y `cursos_instructore` → `CursoInstructor` para seguir la convención PascalCase de los modelos PHP. No se renombraron las tablas físicas ni se agregó migración: cada clase declara `$table = 'cursos_participantes'` y `$table = 'cursos_instructores'`, respectivamente, por lo que el esquema y los datos locales quedan intactos.

Se actualizaron imports y usos en `Curso`, `User`, controladores de cursos, inscripciones, instructor, constancias, encuestas, usuarios y verificación pública, además de las pruebas de esquema. También se corrigió `CursoInstructor::instructor()` para referenciar `Instructor::class` (antes usaba el nombre en minúsculas, resuelto igualmente por PHP).

Validación realizada:

1. **Resolución de tablas:** `ModelosRelacionHttpTest` comprueba la tabla física de ambos modelos y que las relaciones de `Curso` devuelvan las clases renombradas.
2. **Calificación por HTTP:** un instructor guarda una calificación y la prueba confirma la fila actualizada en la tabla pivote correspondiente, sin crear tablas nuevas.
3. **Verificación pública:** un folio de participante acreditado sigue resolviendo por `/verificar/{numero}` con estado válido, cubriendo el contrato de QR.
4. **Suite:** 57 pruebas y 1260 aserciones aprobadas en base de datos y rutas; `php -l` sin errores en los archivos tocados.

Las tablas físicas de este lote se renombraron en el lote siguiente; ver «Octavo cambio de negocio».

## Octavo cambio de negocio (tablas pivote)

Aprobado por el usuario: renombrar `cursos_participantes` → `curso_participante` y `cursos_instructores` → `curso_instructor`, el nombre singular que Laravel infiere para las relaciones muchos a muchos. Se agregó la migración `2026_12_08_000100_rename_pivot_tables_to_laravel_convention.php`, que renombra tablas, índices y claves foráneas. Las claves foráneas conservan `CASCADE`; los datos, folios y URLs no cambian.

Se actualizaron modelos, relaciones `belongsToMany`, SQL crudo de cursos y verificación pública, seeder de demostración, pruebas y documentación.

Validación realizada:

1. **SQLite aislada:** `PivotesConvencionTest` comprueba renombre, reversión, datos, índices y eliminación en cascada; `ModelosRelacionHttpTest` confirma el esquema final y los flujos HTTP de calificación y verificación.
2. **MariaDB aislada:** instalación desde cero (39 migraciones), datos de prueba, reversión y nueva aplicación del renombre; se verificaron índices y claves foráneas nuevas, la conservación de calificación y folio, y la eliminación en cascada.
3. **Base local:** respaldo en `/tmp/opencode/cad-schema-before-pivotes.sql`, migración aplicada a `cad` y verificación de tablas, índices y claves foráneas.
4. **Suite:** 70 pruebas y 1318 aserciones aprobadas en base de datos y rutas.

## Noveno cambio de negocio (unicidad de pivotes)

Aprobado por el usuario: un participante o instructor no puede estar dos veces en el mismo curso. El curso sí puede replicarse en otro periodo con distinto `numero_registro`, de modo que el par (`curso_id`, participante o instructor) es único y el nombre del curso no interviene. Se agregó la migración `2026_12_08_000200_add_unique_pairs_to_pivot_tables.php` con los índices `curso_participante_curso_id_participante_id_unique` y `curso_instructor_curso_id_instructor_id_unique`; la reversión los retira sin tocar datos.

Además de la restricción de base de datos, `CursoParticipanteController@store` consulta si el participante ya está inscrito y responde con `Ya estás inscrito en este curso.` antes de intentar el alta, para no depender del error SQL.

Validación realizada:

1. **SQLite aislada:** `UnicidadPivotesTest` confirma los índices únicos, el rechazo de duplicados, la convivencia en cursos distintos y la reversión. `InscripcionUnicaHttpTest` cubre la segunda inscripción por HTTP.
2. **MariaDB aislada:** instalación desde cero (40 migraciones), datos de prueba, rechazo de duplicados con `1062`, reversión sin índices únicos y conservación de datos.
3. **Base local:** respaldo en `/tmp/opencode/cad-schema-before-unicidad.sql`, migración aplicada a `cad` (40 migraciones) y verificación de índices.
4. **Suite:** 82 pruebas y 1765 aserciones aprobadas en base de datos, rutas y documentación.

## Décimo cambio de negocio (solicitudes de curso)

Aprobado por el usuario: renombrar la tabla `dncs` → `solicitudes_curso` y el modelo `dnc` → `SolicitudCurso`, manteniendo las rutas canónicas `solicitudes.*` y los alias legacy. Se agregó la migración `2026_12_08_000300_rename_dncs_to_solicitudes_curso.php`, que renombra la tabla, sus índices y sus claves foráneas; ambas siguen con `CASCADE`. El modelo declara `$table = 'solicitudes_curso'` porque Laravel inferiría `solicitud_cursos`.

Se actualizaron `SolicitarCursoController`, el enlace de modelo de `CursoController@create`, la validación `exists:solicitudes_curso,id`, el seeder de demostración, la prueba de compatibilidad de rutas, el diccionario y la auditoría de nomenclatura.

Validación realizada:

1. **SQLite aislada:** `SolicitudesCursoTest` comprueba renombre, reversión, datos, índices y eliminación en cascada; `CompatibilidadFaseDosTest` confirma las rutas canónicas y legacy con el modelo renombrado.
2. **MariaDB aislada:** instalación desde cero (41 migraciones), datos de prueba, índices y claves foráneas nuevas, eliminación en cascada, reversión con la tabla `dncs` y sus índices originales.
3. **Base local:** respaldo en `/tmp/opencode/cad-schema-before-solicitudes.sql`, migración aplicada a `cad` (41 migraciones) y verificación de índices.
4. **Suite:** 86 pruebas y 1786 aserciones aprobadas en base de datos, rutas y documentación; suite completa con 103 aprobadas y los 8 fallos preexistentes de Breeze (`EmailVerificationTest`, `RegistrationTest`, `ProfileTest`).

## Undécimo cambio de negocio (relaciones de diplomado)

Aprobado por el usuario: renombrar `solicitud_docentes` → `diplomado_participante` y `solicitud_instructores` → `diplomado_instructor`, con las clases `DiplomadoParticipante` y `DiplomadoInstructor` y `$table` explícito. Se conserva `estatus` como único estado (`0` pendiente, `1` negada, `2` aprobada). Se retiraron `status`, `user_id` y `curso_id` por ser legado sin lecturas; `comentarios` se renombró a `comentario_revision`; y se agregó un índice único por (`diplomado_id` + participante o instructor), porque una persona no se repite en el mismo diplomado pero sí puede solicitar otro.

Migraciones:

1. `2026_12_08_000400_rename_solicitud_tables_to_diplomado_convention.php`: renombra tablas, índices y claves foráneas conservando `SET NULL`.
2. `2026_12_08_000500_add_unique_pairs_to_diplomado_tables.php`: agrega los índices únicos por par.
3. `2026_12_08_000600_drop_legacy_columns_from_diplomado_tables.php`: elimina `status`, `user_id` y `curso_id` y renombra `comentarios` en MariaDB; en SQLite reconstruye la tabla conservando datos, claves e índices.

Se actualizaron controladores, SQL crudo de verificación pública, relaciones Eloquent de `Diplomado`, `Participante` e `Instructor`, el seeder de demostración, las pruebas y la documentación. No se cambiaron rutas, URLs de verificación ni el formato de folios.

Validación realizada:

1. **SQLite aislada:** `RelacionDiplomadoTest` comprueba renombre, datos, estatus, folio, cartas, `comentario_revision`, eliminación de columnas, índices únicos y reversión; `RelacionDiplomadoHttpTest` cubre el rechazo de la segunda solicitud, la convivencia en diplomados distintos y la verificación pública de participante e instructor aprobados.
2. **MariaDB aislada:** instalación desde cero (43 migraciones), datos de prueba, verificación de columnas, índices y claves foráneas, reversión de los tres pasos con `solicitud_docentes`/`solicitud_instructores` restauradas y nueva aplicación; los datos, estatus, folios y comentarios se conservaron.
3. **Base local:** respaldo en `/tmp/opencode/cad-schema-before-diplomado.sql`, migración aplicada a `cad` (44 migraciones) y verificación de tablas, columnas, índices y claves foráneas.
4. **Suite:** 113 pruebas aprobadas y 8 fallos preexistentes de Breeze (`EmailVerificationTest`, `RegistrationTest`, `ProfileTest`); el lote enfocado suma 10 pruebas y 61 aserciones nuevas.

## Duodécimo cambio de negocio (integridad de relaciones de diplomado)

Aprobado por el usuario: `diplomado_id` y la persona son obligatorios (`NOT NULL`) en `diplomado_participante` y `diplomado_instructor`. Borrar un diplomado con solicitudes se bloquea (`RESTRICT`) para proteger folios y verificaciones; borrar un participante o instructor elimina sus solicitudes (`CASCADE`), de modo que borrar una cuenta sigue funcionando. Con las columnas obligatorias, el índice único por diplomado + persona protege todos los pares y ya no puede eludirse con `NULL`.

Se agregó la migración `2026_12_08_000700_make_diplomado_relations_required.php`:

1. Preflight: cuenta filas con `diplomado_id` o persona `NULL` y aborta con un mensaje claro si existen; no borra ni reasigna datos en silencio.
2. MariaDB: retira las claves foráneas, cambia las columnas a `NOT NULL` y las recrea con `RESTRICT` y `CASCADE`.
3. SQLite: reconstruye ambas tablas conservando datos, índice único e integridad, porque no permite cambiar nulabilidad ni reglas de clave foránea en sitio.
4. Reversión: restaura `NULL` + `SET NULL`.

Además, `DiplomadosController@destroy` comprueba si el diplomado tiene solicitudes y responde con un mensaje explícito en lugar de dejar que falle el SQL.

Validación realizada:

1. **SQLite aislada:** `RelacionDiplomadoIntegridadTest` comprueba columnas obligatorias, reglas `RESTRICT`/`CASCADE`, rechazo de filas sin relaciones, bloqueo al borrar diplomado, eliminación en cascada al borrar persona, unicidad vigente, aborto con filas huérfanas y reversión. `RelacionDiplomadoHttpTest` cubre la eliminación de la cuenta con sus solicitudes; el bloqueo por HTTP se sustituyó después por el archivo lógico del decimotercer cambio.
2. **MariaDB aislada:** instalación desde cero (45 migraciones), verificación de `NOT NULL`, `RESTRICT` y `CASCADE`, bloqueo real al borrar diplomado, cascada al borrar personas, reversión a `SET NULL`, aborto con una fila huérfana y nueva aplicación tras corregirla.
3. **Base local:** respaldo en `/tmp/opencode/cad-schema-before-integridad.sql`, migración aplicada a `cad` (45 migraciones) y verificación de columnas y reglas.
4. **Suite:** 123 pruebas aprobadas y 8 fallos preexistentes de Breeze (`EmailVerificationTest`, `RegistrationTest`, `ProfileTest`); el lote enfocado suma 10 pruebas nuevas.

## Decimotercer cambio de negocio (archivo lógico de diplomados)

Aprobado por el usuario: separar “archivar” de “borrar”. Un diplomado con solicitudes, módulos o calificaciones se archiva con `deleted_at`; solo se borra físicamente cuando no tiene dependencias. El archivo oculta el diplomado de la gestión activa, pero conserva solicitudes, módulos, calificaciones, folios, constancias y verificación pública, y permite restaurarlo.

Se agregó la migración `2026_12_08_000800_add_soft_deletes_to_diplomados.php`:

1. Agrega `deleted_at` a `diplomados`.
2. Reversión: elimina la columna y devuelve el borrado físico como única vía.

Cambios de aplicación:

1. `Diplomado` usa `SoftDeletes`.
2. `DiplomadosController@destroy` archiva si hay dependencias y hace borrado físico solo si no las hay.
3. `archivados`, `restaurar` y `purgar` gestionan el ciclo de vida del archivo; la purga vuelve a comprobar dependencias.
4. `ConstanciaDiplomadoController` y la numeración anual usan `withTrashed()` para no romper constancias ni folios ya emitidos.
5. Las vistas históricas de participante e instructor incluyen diplomados archivados; las de gestión activa los ocultan.
6. La verificación pública no cambia: su SQL crudo sigue encontrando los folios de diplomados archivados.

Validación realizada:

1. **SQLite aislada:** `RelacionDiplomadoHttpTest` comprueba archivo con solicitudes, verificación pública tras archivar, restauración, purga sin historial, bloqueo de purga con historial, borrado físico sin dependencias y generación de constancias de un diplomado archivado.
2. **MariaDB aislada:** instalación completa (46 migraciones), reversión de `deleted_at`, nueva aplicación y eliminación de la base de prueba.
3. **Base local:** respaldo en `/tmp/opencode/cad-schema-before-softdelete.sql`, migración aplicada a `cad` (46 migraciones) y comprobación de `deleted_at`; archivar, restaurar y consultar archivados se verificó dentro de una transacción revertida.
4. **Suite enfocada:** 104 pruebas aprobadas en `tests/Feature/BaseDatos` y `tests/Feature/Rutas`.

## Decimocuarto cambio de negocio (modelos en convención)

Aprobado por el usuario: el lote 2e normaliza las clases y archivos que aún no seguían la convención singular PascalCase, sin migración y sin cambiar el esquema. `DatoGeneral` declara `$table = 'datos_generales'` porque el inflector no representa ese nombre de dominio; el resto infiere su tabla actual.

Cambios de código:

1. `Calificacion_modulo` → `CalificacionModulo`.
2. `Datos_generale` → `DatoGeneral` con `$table = 'datos_generales'`.
3. `encuesta` → `Encuesta`.
4. `historial_usuario` → `HistorialUsuario`.
5. `user_role` → `UserRole`.
6. `periodo.php` → `Periodo.php`; la clase ya se llamaba `Periodo`.
7. `User_RoleSeeder` → `UserRoleSeeder` y `userSeeder.php` → `UserSeeder.php`.

Se actualizaron controladores, modelos, seeders y pruebas que referenciaban las clases anteriores. No se renombraron los métodos de relación (`datos_generales`, `user_roles`), las tablas, las columnas, las rutas, los folios ni las URLs de verificación. `DatabaseSeeder` invoca las clases nuevas.

Validación realizada:

1. `php -l` sin errores en los 27 archivos PHP tocados.
2. `composer dump-autoload -o` en el contenedor: 6591 clases, sin referencias antiguas en el classmap.
3. `ModelosEsquemaTest` recorre todos los modelos y exige tabla real y `$fillable` existente; se agregó la comprobación de tabla física para los seis modelos renombrados.
4. Suites `tests/Feature/BaseDatos` y `tests/Feature/Rutas`: 106 pruebas y 1511 aserciones aprobadas.
5. Suite completa: 118 aprobadas y 19 fallos heredados de Breeze (`tests/Feature/Auth/*` y `tests/Feature/ProfileTest.php`), sin relación con este lote. `route:cache` y `route:clear` exitosos.

**Límite conocido:** `composer dump-autoload` no puede ejecutarse desde el PHP del host porque `vendor/` pertenece a `root`; se ejecutó dentro del contenedor `cad-app-1`, que es el entorno de ejecución del proyecto.

## Decimoquinto cambio de negocio (unicidad de asignaciones de rol)

Aprobado por el usuario: una cuenta no puede acumular el mismo rol dos veces. Se conserva la tabla `user_roles` y se agrega el índice único `user_roles_user_id_role_id_unique`.

Migración `2026_12_09_000000_add_unique_pair_to_user_roles.php`:

1. Consulta los pares (`user_id`, `role_id`) repetidos; si existen, lanza una excepción con el detalle y no borra datos.
2. Agrega el índice único por par.
3. Reversión: en MariaDB restituye el índice simple `user_roles_user_id_foreign` antes de retirar el único, porque el motor lo usa como soporte de la clave foránea; en SQLite solo retira el índice.

Cambios de aplicación:

1. `RegisteredUserController` deduplica los roles del formulario y usa `roles()->syncWithoutDetaching(...)` en lugar de `user_roles()->attach(...)`. También localiza el rol de instructor con `Role::INSTRUCTOR` y tolera su ausencia.
2. Se elimina la relación duplicada `User::user_roles()`; sus consumidores usan `roles()` en el controlador de capacitación externa, los layouts de diplomados y externa y la ficha de usuario.
3. `phpunit.xml` fija `APP_ENV`, `DB_CONNECTION` y `DB_DATABASE` con `force="true"` para que la suite no herede el `.env` del contenedor y no ejecute `RefreshDatabase` sobre la base MySQL local.

Validación realizada:

1. **SQLite aislada:** `UnicidadUserRolesTest` cubre la existencia del índice, el rechazo de un duplicado, el colapso de roles repetidos con `syncWithoutDetaching`, el registro HTTP con rol repetido y el aborto del preflight.
2. **MariaDB local:** se aplicó la migración, se revirtió y se reaplicó; se verificaron los índices y la restitución de `user_roles_user_id_foreign` antes de retirar el único.
3. Suites `tests/Feature/BaseDatos` y `tests/Feature/Rutas`: 111 pruebas y 1519 aserciones aprobadas.
4. Suite completa: 123 aprobadas y 19 fallos heredados de Breeze (`tests/Feature/Auth/*` y `tests/Feature/ProfileTest.php`), sin relación con este lote.

**Hallazgo de validación:** la primera ejecución de la prueba usó MySQL porque el entorno del contenedor pisa `phpunit.xml`; la base local no contenía datos de negocio. Se retiraron los artefactos de prueba, se restauró el índice y se fijó el aislamiento de la suite con `force="true"`.

## Decimosexto cambio de negocio (nombres de relación)

Aprobado por el usuario: los métodos de relación dejan de usar nombres heredados de tablas antiguas. No cambia el esquema, las columnas, los datos ni las consultas resultantes.

Renombres aplicados:

1. `Curso::cursos_participantes()` → `Curso::cursoParticipantes()`.
2. `Curso::cursos_instructores()` → `Curso::cursoInstructores()`.
3. `User::datos_generales()` → `User::datoGeneral()` (sigue siendo `hasOne(DatoGeneral::class)` sobre `datos_generales`).
4. `Diplomado::solicitud_instructor()` se retiró porque duplicaba `solicitudesInstructores()`; los consumidores usan la relación vigente.

Se actualizaron controladores, vistas (incluidas las cadenas de carga anticipada `user.datoGeneral`), seeders y pruebas. También se corrigieron en `User` dos referencias heredadas: `departamento::class` → `Departamento::class` y el import `App\models\Curso` → `App\Models\Curso`; se retiró el import inexistente `CursoInscrito`.

Validación realizada:

1. `php -l` sin errores en todos los archivos modificados.
2. Nueva prueba `RelacionesConvencionTest`: verifica que las relaciones resuelven los modelos correctos, que `User::departamento()` resuelve `Departamento` y que los nombres heredados ya no existen.
3. Suites `tests/Feature/BaseDatos` y `tests/Feature/Rutas`: 116 pruebas y 1532 aserciones aprobadas.
4. Suite completa: 128 aprobadas y 19 fallos heredados de Breeze (`tests/Feature/Auth/*` y `tests/Feature/ProfileTest.php`), sin relación con este lote.
5. `view:cache` y `view:clear`: exitosos.

**Cierre de la deuda menor de relaciones (mismo lote):**

1. `Diplomado::solicitudDocentes()` se retiró porque duplicaba `solicitudesParticipantes()`; `ModuloController` usa la relación vigente.
2. `Participante::solicitudDocentes()` → `participante::solicitudesDiplomado()`.
3. `Instructor::solicitudInstructores()` → `instructor::solicitudesDiplomado()`.
4. `User::cursosinscritos()` → `user::inscripciones()`.

Con esto ningún método de relación conserva nombres heredados. `RelacionesConvencionTest` verifica las nuevas relaciones y la ausencia de las anteriores.

Validación actualizada: suites `tests/Feature/BaseDatos` y `tests/Feature/Rutas` con 118 pruebas y 1544 aserciones aprobadas; suite completa con 130 aprobadas y los mismos 19 fallos heredados de Breeze; `view:cache` y `view:clear` exitosos.

## Decimoséptimo cambio de negocio (nombre canónico de la cuenta)

Aprobado por el usuario: el nombre de la persona vive en `datos_generales`; `users.nombre` era una columna duplicada y muerta. El alta (`RegisteredUserController`) ya escribía solo en `datos_generales`; la edición y las vistas leían `datoGeneral->nombre`; solo `UserFactory` llenaba `users.nombre` y tres layouts lo usaban como último recurso, por lo que el nombre del menú quedaba vacío en producción.

Migración `2026_12_09_000100_remove_nombre_from_users_table.php`:

1. Preflight: si una cuenta tiene `users.nombre` y no tiene fila en `datos_generales`, aborta e informa los `id` y correos afectados; no borra nada.
2. Si `datos_generales.nombre` está vacío y `users.nombre` tiene valor, lo copia antes de retirar la columna.
3. Retira `users.nombre`.
4. Reversión: vuelve a crear la columna y la rellena con `datos_generales.nombre`.

Cambios de aplicación: `UserFactory` deja de declarar `nombre`; los tres layouts usan `datoGeneral` y, si no existe, muestran el correo de la cuenta en lugar de una propiedad inexistente. No cambian tablas distintas, datos, rutas, folios ni URLs.

Validación: `NombreCuentaTest` cubre la ausencia de la columna, la copia previa, el aborto ante cuentas sin datos generales y la reversión.

## Decimoctavo cambio de negocio (capacitación externa vinculada a la cuenta)

Aprobado por el usuario: cada capacitación externa pertenece a una cuenta, sin perder el correo con el que se capturó. La propiedad se determinaba comparando `correo` como cadena, por lo que un cambio de correo hacía perder los registros y dos cuentas con el mismo correo se mezclaban.

Migración `2026_12_09_000200_add_user_id_to_capacitaciones_externas.php`:

1. Agrega `user_id` nullable con clave foránea a `users` y `nullOnDelete` (en SQLite, columna indexada sin FK).
2. Rellena `user_id` por coincidencia de correo.
3. Conserva `correo` como dato histórico: los folios y constancias ya emitidos lo referencian y un registro puede sobrevivir a su cuenta.
4. Reversión: retira la clave foránea o el índice y la columna; conserva registros y correos.

Cambios de aplicación:

1. `RegistroCapacitacionesExt` declara `user_id` asignable y la relación `user()`.
2. `store` guarda el vínculo además del correo.
3. `mis_capacitaciones` y `filtrar` usan `delUsuario()`: `user_id` para registros nuevos y correo solo para históricos sin vínculo.
4. `destroy` compara `user_id` y conserva la comparación por correo como respaldo heredado.
5. `ConstanciaController` resuelve la cuenta con `$capacitacion->user` y, si no existe, por correo.
6. El formulario externo indica que la capacitación queda vinculada a la cuenta.

Validación: `CapacitacionExternaUsuarioTest` cubre el alta con vínculo, la consulta propia, la exclusión de registros ajenos, el borrado autorizado y denegado, el registro heredado sin vínculo, el relleno por correo y la reversión.

## Aislamiento de la suite de pruebas

La corrida de validación reveló que `phpunit.xml` fijaba `DB_CONNECTION=sqlite` con `force="true"`, pero Laravel seguía usando MySQL: el contenedor exporta `DB_CONNECTION=mysql` y `APP_ENV=local` como variables reales del proceso, y el repositorio inmutable de Laravel lee `$_SERVER` antes que `$_ENV`. `force` de PHPUnit solo escribe `putenv` y `$_ENV`.

Corrección: `phpunit.xml` declara las mismas variables como `<server>` además de `<env>`, de modo que `$_SERVER` también queda aislado. La prueba `EntornoPruebasTest` falla de inmediato si la suite deja de usar SQLite en memoria, para impedir que un `RefreshDatabase` vuelva a migrar la base de desarrollo.

Validación final:

1. `php -l` sin errores en migraciones, modelos, controladores y pruebas modificados.
2. `EntornoPruebasTest`: la suite usa `sqlite` y `:memory:`.
3. Suites `tests/Feature/BaseDatos` y `tests/Feature/Rutas`: 130 pruebas y 1569 aserciones aprobadas.
4. Suite completa: 153 aprobadas y 8 fallos heredados de Breeze (`tests/Feature/Auth/*` y `tests/Feature/ProfileTest`), sin relación con estos lotes: el esquema no tiene `email_verified_at` y el registro público está deshabilitado.
5. MariaDB local: ambas migraciones aplicadas; `users.nombre` ausente, `capacitaciones_externas.user_id` presente y sin datos de negocio afectados.
6. `view:cache` y `view:clear`: exitosos.

## Decimonoveno cambio de negocio (archivo lógico de solicitudes de curso)

Aprobado por el usuario: recuperar la gestión de solicitudes DNC por estatus sin perder historial. Se agregó la migración reversible `2026_12_18_000000_add_soft_deletes_to_solicitudes_curso.php` (`deleted_at` nullable en `solicitudes_curso`).

Cambios de aplicación:

1. `SolicitudCurso` usa `SoftDeletes`.
2. `SolicitarCursoController@destroy` conserva la comprobación de propiedad (dueño, administración o CAD): las pendientes (`estatus=0`) se eliminan físicamente con `forceDelete`; las negadas (`estatus=1`) se archivan con borrado lógico; las aceptadas (`estatus=2`) se rechazan sin cambios.
3. `Mis solicitudes` muestra `Eliminar` en pendientes y `Archivar` en negadas, con formularios DELETE y CSRF; conserva `Ver detalles` en todos los estatus y no ofrece retiro en aceptadas.
4. Los listados activos de jefatura y administración omiten las archivadas por el alcance de `SoftDeletes`.

Validación realizada:

1. **SQLite aislada:** `ArchivoSolicitudesTest` comprueba la columna, el archivo lógico con conservación de datos, el borrado físico de pendientes y la reversión de la migración. `SolicitudesArchivoHttpTest` cubre las acciones por estatus, la visibilidad de botones, la exclusión de listados activos, el bloqueo de aceptadas y el rechazo de solicitudes ajenas.
2. **Base local:** migración aplicada a `cad` (migración 50).
3. **Rutas:** se reordenaron las rutas estáticas `/solicitudes` antes de `/solicitudes/{solicitud}` para que `solicitudes.create` no se confunda con el binding de detalle.

## Vigésimo cambio de negocio (verificación de correo y recuperación de acceso)

Aprobado por el usuario: rehabilitar la verificación de correo y la recuperación de contraseña por email manteniendo el registro público deshabilitado. Se agregó la migración reversible `2026_12_18_000100_add_email_verified_at_to_users_table.php`.

Cambios de aplicación:

1. `User` implementa `MustVerifyEmail`; las cuentas nuevas creadas por administración o CAD quedan con `email_verified_at` nulo y reciben la notificación de verificación al dispararse `Registered`. El enlace firmado marca el correo como verificado y el reenvío autenticado vuelve a enviar la notificación.
2. `ProfileController@update` tolera cuentas sin `datos_generales` creando el registro si falta, solo procesa `cvu` cuando existe perfil de instructor y, si cambia el email, reinicia `email_verified_at` y reenvía la verificación.
3. La vista de perfil usa accesos tolerantes a `datoGeneral` nulo; el enlace `password.request` está visible en el login. El alta `/register` sigue restringida a administración/CAD autenticados.
4. `UserFactory` crea `DatoGeneral` y marca `email_verified_at` por defecto; las pruebas Breeze, `EmailVerificationTest`, `PasswordResetTest`, `AuthenticationTest` y `ProfileTest` se actualizaron a la aplicación real.

Validación realizada:

1. **SQLite aislada:** pruebas de autenticación, verificación, reenvío, recuperación con nueva contraseña, perfil con email cambiado, cuenta sin datos generales, CVU sin instructor y alta administrativa con verificación posterior.
2. **Base local:** migración aplicada a `cad` (migración 51).
3. **Corte anterior:** 180 pruebas y 1886 aserciones aprobadas; `route:cache`/`route:clear` y `view:cache`/`view:clear` exitosos. La ejecución actual del lote incluye pruebas adicionales y se registra al final del apartado 23.

## Vigésimo primer cambio de negocio (seeders e instalación limpia)

Aprobado como parte del cierre documental: una instalación desde cero debe crear la cuenta administrativa completa sin mezclar datos demo ni de pruebas.

Cambios:

1. `DatabaseSeeder` instala de forma idempotente departamentos, periodos, roles, `UserSeeder`, `InitialSeeder` y `UserRoleSeeder`; `UserSeeder` y `UserRoleSeeder` ya no dependen de IDs fijos ni de `users.nombre`.
2. `InitialSeeder` crea `datos_generales` y perfil `participante` de la cuenta administrativa por correo. `DemoSeeder` queda como escenario para revisión humana solo en `APP_ENV=local`.
3. `PruebasSeeder` queda limitado a `APP_ENV=testing`; ambas siembras consumen el mismo escenario sintético coherente, pero con cuentas aisladas (`@example.test`) y propósitos distintos. Se eliminaron `CursoSeeder` y `SugeridoSeeder` obsoletos.
4. El escenario usa títulos de capacitación de referencia para 2025, 2026 y propuestas enero 2027, pero no importa nombres, correos, RFC ni datos personales del Excel. Incluye cursos con acreditaciones variadas, encuestas, DNC pendiente/negada/atendida y una capacitación externa validada con folio ficticio.
5. Se documentó el flujo: instalación base con `migrate --force` y `db:seed`; los seeders de demo y pruebas se ejecutan explícitamente y en entornos aislados.

Validación realizada:

1. **SQLite aislada:** `InstalacionSeedersTest` cubre instalación limpia con cuenta administrativa, rol, datos generales, departamento y participante; idempotencia de la siembra; ausencia de datos demo; creación determinista de pruebas; rechazo de `PruebasSeeder` fuera de testing y de `DemoSeeder` fuera de local.
2. **Suite completa:** 190 pruebas y 1952 aserciones aprobadas en el cierre de este lote.
3. **Aprobación semántica:** registrada en [`aclaraciones-vocabulario.md`](aclaraciones-vocabulario.md), sección 0; implementación y pruebas progresivas por proceso.

## Vigésimo segundo cambio de negocio (detalle obligatorio del origen DNC “Otro”)

Aprobado por el usuario el 2026-12-18: si la jefatura elige “Otro” como origen de la necesidad, debe explicar el origen para que el registro no sea ambiguo. La tabla sigue representando solicitudes individuales capturadas por jefaturas como parte del instrumento DNC.

Cambios:

1. Migración reversible `2026_12_18_000200_add_origen_otro_to_solicitudes_curso.php`: añade `origen_otro` nullable para no inventar texto en las solicitudes históricas; la interfaz y la validación del alta requieren el detalle solo cuando `origen = Otro`.
2. El modelo centraliza el catálogo de origen y prioridad; el controlador valida los valores admitidos, recorta el detalle y lo limpia cuando el origen no es “Otro”. El buscador incluye origen y su detalle.
3. El formulario muestra el campo condicional y el detalle se consulta en la ficha DNC. Las pruebas HTTP cubren aceptación, rechazo por omisión y migración reversible.
4. La interfaz diferencia identificadores: curso interno requiere “Número de registro”; capacitación externa (curso o diplomado) puede recibir “Folio”.
5. Se actualiza vocabulario: DNC es el instrumento y la solicitud individual la registra la jefatura; la atención se refleja al asociar un curso.

Validación realizada:

1. **SQLite aislada:** prueba de guardado de detalle, validación condicional y reversibilidad sin pérdida de solicitudes; suite de seeders verifica escenarios deterministas.
2. **MariaDB local:** columna `origen_otro` aplicada como migración 52; Excel de referencia permanece local y no se integra a Git.
3. **Pruebas completas:** el corte de este lote fue de 190 pruebas y 1952 aserciones; el cierre posterior se registra separadamente.

## Vigésimo tercer cambio de negocio (catálogos y transiciones semánticas)

Implementación progresiva de las reglas aprobadas en la sección 0 de `aclaraciones-vocabulario.md`:

1. `cursos.tipo` valida `Curso`, `Taller`, `Curso/Taller`; `cursos.clase` valida `Docente`, `Profesional`. `diplomados.tipo` valida `Interno`, `Externo`; `diplomados.clase` valida `Docente`, `Profesionalizante`. El alta de usuario valida `tipo = 1/2/3`.
2. Una solicitud DNC solo puede negarse si está pendiente; solo una DNC pendiente puede convertirse en curso.
3. Una decisión de solicitud de diplomado solo puede aplicarse mientras la solicitud está pendiente.
4. Capacitación externa validada o rechazada conserva su decisión y folio; se bloquea una segunda revisión que cambie esos datos.
5. Calificaciones siguen el flujo `0 → 1 → 2`; la coordinación solo entrega o devuelve registros cargados (`1`), y una vez entregadas (`2`) no se devuelven directamente.
6. Se agregan BDD en `features/plan/catalogos-y-transiciones.feature` y pruebas HTTP de catálogos, transiciones de calificaciones, solicitudes DNC/diplomado y capacitación externa.

Validación realizada:

1. **SQLite aislada:** pruebas específicas de `DuracionCursoHttpTest`, `RelacionDiplomadoHttpTest`, `SolicitudesArchivoHttpTest`, `CapacitacionExternaUsuarioTest` y `EstadoCalificacionesCursoHttpTest`.
2. **Suite completa:** en el corte de este lote se aprobaron 190 pruebas y 1952 aserciones, sin fallos.

## Vigésimo cuarto cambio de negocio y cierre de preproducción (2026-12-19)

- **Vínculo DNC→curso:** `2026_12_19_000000_add_solicitud_curso_id_to_cursos.php` añade `cursos.solicitud_curso_id` nullable, único y con FK `ON DELETE SET NULL`. El alta del curso guarda vínculo, instructores y estatus `2` en una transacción con bloqueo; se rechazan solicitudes negadas, archivadas o ya vinculadas. `SolicitarCursoController::negar` solo actúa sobre solicitudes pendientes. Los registros históricos sin vínculo comprobado permanecen en `NULL`.
- **Reversión:** `down()` cubre SQLite y MariaDB. Elimina columna, índice y clave foránea conservando cursos y solicitudes, pero pierde los vínculos almacenados; en datos reales requiere respaldo y autorización.
- **MariaDB 11.8.9 aislada:** se aplicaron las 53 migraciones desde cero y se sembró la instalación base dos veces conservando una sola cuenta y su contraseña; `DemoSeeder` y `PruebasSeeder` se ejecutaron dos veces cada uno en bases separadas. El esquema limpio tiene 24 tablas, 236 columnas, 70 entradas de índices y 29 claves foráneas. La base local `cad` recibió después la migración 53 con autorización del usuario y coincide con ese esquema, conservando los datos de prueba; no fue necesario `migrate:fresh`.
- **Actualización y semántica SQL:** una copia histórica aislada con 52 migraciones y datos de ejemplo actualizó a 53 conservando 2 cursos y 4 solicitudes. Se comprobaron en MariaDB el rechazo de duplicados y de FK inexistentes, la conservación del curso con vínculo nulo al eliminar la solicitud, el rollback de la 53 y su reaplicación.
- **Cuentas inactivas:** `VerificarCuentaActiva` bloquea sesiones web y tokens API de cuentas inactivas, y `LoginRequest` exige `estatus = 1`; recuperación y verificación no reactivan la cuenta.
- **Encuestas y jefatura:** la participación se cuenta como Sí/No sin alterar la acreditación; la consulta de resultados se autoriza a coordinación, jefatura vigente del departamento del curso e instructores; cada departamento conserva una sola jefatura vigente.
- **Cuenta inicial:** `INITIAL_ADMIN_EMAIL` e `INITIAL_ADMIN_PASSWORD` se configuran fuera de Git; se exige contraseña de al menos 12 caracteres para crearla. La siembra no cambia contraseñas existentes ni convierte silenciosamente en administrador a una cuenta sin ese rol.
- **Diplomados externos:** administración puede seguir registrando ofertas externas para control institucional en Diplomados. La capacitación externa individual con evidencia y folio es un flujo separado; no existe enlace automático entre ambos.
- **Validación final:** suite completa con 219 pruebas aprobadas y 2279 aserciones en SQLite; `php -l` en todos los PHP modificados, `route:cache`/`route:clear`, `view:cache`/`view:clear` y `git diff --check` exitosos. El YAML de CI se validó localmente.
- **Pendiente de despliegue:** aplicar la migración 53 en la base destino con respaldo y autorización; configurar correo y credenciales iniciales únicas fuera de Git. El workflow remoto en GitHub Actions ya se validó el 2026-12-21 (run `50914872762`, tres jobs en verde). El Excel de referencia continúa local y excluido de Git.

## Criterio de aceptación global

El esquema real y el diccionario coinciden en el motor destino; migraciones y seeders funcionan en un entorno aislado; todos los consumidores y relaciones del lote usan los nombres aprobados; no hay pérdidas ni cambios no autorizados de comportamiento, acceso, folios o URLs; las pruebas relevantes pasan o las limitaciones preexistentes quedan documentadas. El inventario actual por sí solo no satisface estos criterios.
