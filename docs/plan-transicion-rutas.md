# Plan de transición de rutas

> **Cierre de preproducción:** los cambios de métodos HTTP, guardarraíles y validaciones finales se documentan en [cierre-preproduccion.md](cierre-preproduccion.md).

**Estado:** fases 0 a 3 cerradas y fase 4 en vigor como revisión continua. La fase 0 no cambió nombres ni URLs visibles; la fase 3 retiró los aliases legacy tras confirmar que la plataforma nunca estuvo en producción.  
**Línea base:** [`auditoria-rutas.md`](auditoria-rutas.md) e [`inventario-rutas.csv`](inventario-rutas.csv), corte final del 18 de diciembre de 2026 (línea base original del 5 de diciembre de 2026).  
**Alcance:** rutas web y API propias de la aplicación. Quedan fuera las rutas de infraestructura de Ignition y Sanctum.

## 1. Resumen ejecutivo

La auditoría muestra una plataforma estable en funcionamiento, pero con una convención de rutas que se fue acumulando por capas: módulos, roles y tipos de operación conviven en el mismo archivo, y los nombres alternan puntos, guiones bajos, mayúsculas y camelCase. El problema principal no es que los enlaces usen URLs escritas a mano —la navegación ya consume nombres de ruta— sino que **el nombre de ruta se volvió un contrato interno inconsistente** y que algunas URLs públicas ya están distribuidas en documentos y correos.

La transición propuesta separa dos contratos:

| Contrato | Qué es | Cómo se cambia |
|---|---|---|
| **Nombre de ruta** | Referencia interna usada por `route()` y `routeIs()` | Se actualiza en el mismo cambio que sus consumidores; si hay duda, se conserva un alias temporal. |
| **URI** | Dirección visible, enlaces externos, QR y correos | Se cambia después del nombre, con redirección permanente o alias de compatibilidad. |

**Estrategia:** congelar → corregir higiene sin cambiar contratos → introducir nombres canónicos → normalizar URIs → retirar aliases con evidencia → dejar guardarraíles.

**Duración estimada:** 8 a 10 semanas de trabajo efectivo, más una ventana de observación de 60 días antes de retirar aliases. La estimación es relativa y dependía de la capacidad del equipo y de las pruebas de módulo, que se añadieron como humo en la fase 0.

**Lo que no se toca:** nombres y URLs estándar de Laravel para autenticación (`login`, `logout`, `password.*`, `verification.*`, `profile.*`) y las URLs públicas de verificación de documentos. Estas últimas son contratos externos impresos en constancias y reconocimientos.

### 1.1 Línea base en cifras

La auditoría original del 5 de diciembre registró 138 rutas propias, 142 en `route:list`, 23 URIs con mayúsculas y 134 rutas con nombre. Tras cerrar la fase 3, el estado del inventario es:

| Indicador | Valor |
|---|---:|
| Rutas propias (web + API) | 130 |
| Rutas de infraestructura (Ignition + Sanctum) | 4 |
| Total en `route:list` | 134 |
| Rutas propias con nombre | 127 |
| Rutas propias sin nombre | 3 |
| URIs propias con mayúsculas | 0 |
| Nombres `legacy.*` activos | 0 |
| Aliases de URI retirados | 81 URIs únicas (88 nombres) |
| Pares de alias `externa.*` / `capacitacionesext.*` | 0 (retirados) |
| Nombres de parámetro distintos | 17 |
| Llamadas literales a `route()` / `routeIs()` | 523 en 106 archivos |
| Rutas con nombre sin referencia literal | 2 (`password.reset`, `verification.verify`) |
| Comparaciones `routeIs('dashboard')` sin ruta | 0 |

### 1.2 Estado de ejecución

| Fase | Estado | Evidencia |
|---|---|---|
| 0. Preparación e higiene | Cerrada. Suite de rutas en verde y `route:cache` validado en contenedor. Deuda externa: pruebas legacy de Auth/Profile. | Commits `fc7a4ae` y `8e00a7a` |
| 1. Nombres canónicos | Cerrada. Lotes 1 (usuarios), 2 (cursos, instructor y encuestas), 3 (solicitudes), 4 (diplomados), 5 (capacitación externa) y 6 (autenticación y verificación pública) aplicados o congelados. | `9258271`, `cc4ea0b`, `ffff030`, `ecffd14`, `8d49c14`, lote 5 externo y lote 6 de contratos |
| 2. Normalización de URIs | Cerrada. Lotes 1 (usuarios y DNC), 2 (cursos), 3 (encuestas, instructor y documentos), 4 (diplomados) y 5 (capacitación externa) aplicados con compatibilidad; la autorización de los aliases legacy quedó alineada con su ruta vigente. | `e4fef72`, `8c6145a`, `88afe77`, `8423419`, `3c865e8`, `460e61f` |
| 3. Retiro de aliases | Cerrada. Retirados 88 aliases `legacy.*`, 81 URIs únicas y 56 métodos/helpers de compatibilidad; guardarraíles en `RutasRetiradasTest` y `RutasCanonicasTest`. | `0c553aa`, `76efc54` |
| 4. Guardarraíles | En vigor (base aplicada). Suite `tests/Feature/Rutas` y validación de `route:cache` en contenedor; revisión continua. | `76efc54` y commits posteriores |

**Bitácora:**

| Fecha | Cambio | Commit |
|---|---|---|
| 2026-12-05 | Auditoría e inventario de rutas | `4089c4b` |
| 2026-12-05 | Plan de transición | `98612da` |
| 2026-12-05 | Fase 0: higiene, closures, navegación y pruebas | `fc7a4ae` |
| 2026-12-05 | Cierre fase 0: suite aislada en SQLite, humo corregido y validación de `route:cache` | `8e00a7a` |
| 2026-12-05 | Fase 1, lote 1: nombres canónicos de usuarios sin cambiar URIs | `9258271` |
| 2026-12-05 | Fase 1, lote 2a: nombres canónicos de cursos internos sin cambiar URIs | `cc4ea0b` |
| 2026-12-06 | Fase 1, lote 2b: nombres canónicos de instructor y encuestas sin cambiar URIs | `ffff030` |
| 2026-12-06 | Fase 1, lote 3: nombres canónicos de DNC y solicitudes sin cambiar URIs | `ecffd14` |
| 2026-12-06 | Fase 1, lote 4: nombres canónicos y limpieza de registro redundante en diplomados | `8d49c14` |
| 2026-12-06 | Fase 1, lote 5: nombres canónicos de capacitación externa sin cambiar URIs | `985eb74` |
| 2026-12-06 | Fase 1, lote 6: autenticación y verificación pública congeladas con pruebas de contrato | `e01479d` |
| 2026-12-06 | Fase 2, lote 1: normalización de URIs de usuarios y DNC con compatibilidad legacy | `e4fef72`, `8c6145a`, `88afe77` |
| 2026-12-06 | Fase 2, lote 2: normalización de URIs de cursos con compatibilidad legacy | `8423419`, `3c865e8` |
| 2026-12-08 | Fase 2: alineación de autorización de los 26 alias legacy con su ruta vigente, sin cambiar URIs ni métodos | `460e61f`, `5b06cf8` |
| 2026-12-09 | Fase 2, lotes 3 a 5: normalización de URIs de encuestas, instructor, documentos de curso, diplomados y capacitación externa con compatibilidad legacy | `c60f33b` |
| 2026-12-18 | Fase 3: retiro de aliases legacy, métodos de compatibilidad y guardarraíles de rutas retiradas | `0c553aa`, `76efc54` |
| 2026-12-18 | Cierre documental: auditoría, inventario CSV y plan actualizados al estado final | commit de cierre `docs(rutas)` |

## 2. Principios de la transición

1. **Primero nombres, después URIs.** Cambiar un nombre solo afecta consumidores internos; cambiar una URI afecta enlaces externos, formularios y documentos.
2. **Compatibilidad explícita, no silenciosa.** Todo alias o redirección debe estar declarado, probado y con fecha de retiro.
3. **No mezclar cambio de ruta con cambio de autorización o de negocio.** Un PR de rutas no debe alterar middleware, roles ni reglas del controlador.
4. **Evidencia antes de borrar.** “Sin referencia literal” no significa “sin uso”. Se retira después de telemetría y confirmación funcional.
5. **Framework-first.** Las rutas que Laravel genera o espera se conservan tal cual. No se renombra `password.reset` ni `verification.verify` para “embellecerlas”.
6. **Las URLs públicas son inmutables.** Los QR de constancias, reconocimientos y diplomas se conservan; si algún día cambian, la URL anterior debe seguir resolviendo de forma permanente.

## 3. Convención propuesta

### 3.1 Nombres de ruta

**Formato:** `área.recurso.acción`.

- Minúsculas ASCII.
- Segmentos separados por punto.
- Palabras compuestas dentro de un segmento con guion bajo (`snake_case`).
- Sin camelCase, sin mayúsculas y sin guiones en el nombre.
- Acciones estándar de recurso en inglés: `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`.
- Acciones de dominio en español: `iniciar`, `terminar`, `activar`, `desactivar`, `negar`, `aceptar`, `calificar`, `subir`, `entregar`, `devolver`, `filtrar`.
- Evitar prefijos redundantes: `diplomados.diplomados.*` pasa a `diplomados.gestion.*`.

**Áreas canónicas:** `inicio`, `documentacion`, `profile`, `usuarios`, `periodos`, `departamentos`, `cursos`, `solicitudes`, `instructor`, `encuestas`, `diplomados`, `externa`, `verificacion`, `password`, `verification`.

Ejemplos:

| Actual | Propuesto |
|---|---|
| `cursos_terminados.index` | `cursos.terminados.index` |
| `admin_solicitarcursos.index` | `solicitudes.index` |
| `diplomados.diplomados.create` | `diplomados.gestion.create` |
| `capacitacionesext.actualizarStatus` | `externa.registros.actualizar_status` |
| `guardar.numero.registro` | Eliminado en lote 4b; no queda ruta ni alias legado |

### 3.2 URIs

**Formato:** minúsculas ASCII, segmentos en `kebab-case`, recursos en plural.

- CRUD estándar: `/cursos`, `/cursos/create`, `/cursos/{curso}`, `/cursos/{curso}/edit`.
- Acciones de dominio como subruta: `/cursos/{curso}/iniciar`, `/solicitudes/{solicitud}/negar`, `/usuarios/{usuario}/activar`.
- Sin verbos en mayúsculas ni CamelCase: `/CursosDisponibles` pasa a `/cursos/disponibles`.
- Las rutas estáticas deben declararse antes de las dinámicas para evitar que `{curso}` capture `estadisticas`, `terminados` o `disponibles`.

**Excepciones que se conservan:** `/`, `/inicio`, `/login`, `/logout`, `/profile`, `/password`, `/forgot-password`, `/reset-password/{token}`, `/verify-email`, `/confirm-password`, `/verificar-*`.

### 3.3 Parámetros

- Singular, `snake_case` y basado en el modelo: `{curso}`, `{solicitud}`, `{diplomado}`, `{modulo}`, `{participante}`, `{instructor}`, `{usuario}`, `{periodo}`, `{departamento}`.
- Evitar `{id}` cuando el modelo se conoce.
- Evitar camelCase: `{participanteInscrito}` pasa a `{participante}`.
- Los parámetros de autenticación de Laravel (`{token}`, `{id}`, `{hash}`) se conservan.

Cambiar el nombre de un parámetro puede afectar al *route model binding* y a la firma del controlador. Se hace por ruta, con prueba de la acción, no en bloque.

### 3.4 Dos niveles de cambio

| Nivel | Qué incluye | ¿Entra en esta transición? |
|---|---|---|
| **A. Normalización** | Nombres canónicos, minúsculas, plurales, `kebab-case`, parámetros explícitos, eliminación de duplicados. | Sí. Es el objetivo del plan. |
| **B. Rediseño estructural** | Anidar recursos (`/diplomados/{diplomado}/modulos`), convertir acciones con efecto en GET a POST/PUT, rediseñar `/RegistrarCurso/{id}`. | No en esta transición. Queda como backlog funcional, porque cambia semántica y puede requerir cambios de vistas y validaciones. |

Esta separación evita que una limpieza de rutas se convierta en un rediseño de la aplicación.

## 4. Mapa de nombres por módulo

Las rutas no listadas conservan su nombre actual. La columna “compatibilidad” describe cómo se ejecutó cada lote durante la transición; **tras la fase 3 ya no queda ningún alias activo** y las referencias a compatibilidad temporal deben leerse como registro histórico.

### 4.1 Usuarios y roles

| Nombre actual | Nombre propuesto | Compatibilidad |
|---|---|---|
| `register_user` | `usuarios.create` | Alias temporal; `/register` sigue existiendo. |
| `store_user` | `usuarios.store` | Alias temporal. |
| `usuario.edit` | `usuarios.edit` | Alias temporal. |
| `user.update` | `usuarios.update` | Alias temporal. |
| `usuario.activar` | `usuarios.activar` | Alias temporal. |
| `usuario.desactivar` | `usuarios.desactivar` | Alias temporal. |
| `usuarios.index` | Sin cambio | — |
| `usuario_datos.index` | `usuarios.show` | Alias temporal. |

**Aplicado en el lote 1:** los siete renombres se hicieron sin alias de nombre. Todos los consumidores eran internos y se actualizaron en el mismo cambio; las URIs y los métodos quedaron intactos. Los nombres anteriores ya no están registrados y se fijan con `tests/Feature/Rutas/RenombresRutasTest.php`. La razón técnica está en la sección 7.2.

### 4.2 Cursos internos, instructor y encuestas

| Nombre actual | Nombre propuesto | Compatibilidad |
|---|---|---|
| `cursos.index/store/show/create/edit/update/destroy` | Sin cambio | — |
| `iniciar_cursos.update` | `cursos.iniciar` | Alias temporal. |
| `terminar_cursos.update` | `cursos.terminar` | Alias temporal. |
| `curso_participante.store` | `inscripciones.store` | Alias temporal. |
| `curso_participante.destroy` | `inscripciones.destroy` | Alias temporal. |
| `cursos_cursando.index` | `cursos.cursando.index` | Alias temporal. |
| `cursos_terminados.index` | `cursos.terminados.index` | Alias temporal. |
| `cursos_terminados.show` | `cursos.terminados.show` | Alias temporal. |
| `cursos_disponibles.index` | `cursos.disponibles.index` | Alias temporal. |
| `docente_cursos.index` | Alias de `cursos.disponibles.index` | Alias retirado en fase 3. |
| `cursos_estadisticas.index` | `cursos.estadisticas.index` | Alias temporal. |
| `cursos_estadisticas.show` | `cursos.estadisticas.show` | Alias temporal. |
| `admin.entregar_calificacion` | `cursos.calificaciones.entregar` | Alias temporal. |
| `admin.devolver_calificacion` | `cursos.calificaciones.devolver` | Alias temporal. |
| `curso.pdf` | `cursos.pdf` | Alias temporal. |
| `curso.constancia` | `cursos.constancias.show` | Alias temporal. |
| `curso.reconocimiento.instructor` | `cursos.reconocimientos.instructor` | Alias temporal. |
| `curso.subir_fichatecnica` | `cursos.ficha_tecnica.store` | Alias temporal. |
| `encuesta.formulario` | `encuestas.formulario` | Alias temporal. |
| `encuesta.store` | `encuestas.store` | Alias temporal. |
| `encuesta.resultados` | `encuestas.resultados` | Alias temporal. |
| `instructor.index` | `instructor.cursos.index` | Alias temporal. |
| `instructor.show` | `instructor.cursos.show` | Alias temporal. |
| `instructor.edit` | `instructor.calificaciones.edit` | Alias temporal. |
| `instructor.update` | `instructor.calificaciones.update` | Alias temporal. |
| `instructor.subir_calificacion` | `instructor.calificaciones.subir` | Alias temporal. |

**Deuda funcional resuelta el 2026-12-19:** las rutas canónicas de entregar, devolver y subir calificaciones usan `PUT`, con formularios POST, `@method('PUT')` y CSRF. Las URI permanecen iguales; GET no modifica el estado.

**Aplicado en el lote 2a:** se renombraron `iniciar_cursos.update`, `terminar_cursos.update`, `curso_participante.store`, `curso_participante.destroy`, `cursos_cursando.index`, `cursos_terminados.index`, `cursos_terminados.show`, `cursos_disponibles.index`, `cursos_estadisticas.index`, `cursos_estadisticas.show`, `admin.entregar_calificacion`, `admin.devolver_calificacion`, `curso.pdf`, `curso.constancia`, `curso.reconocimiento.instructor` y `curso.subir_fichatecnica`, conservando URIs y métodos. `docente_cursos.index` se conserva hasta la fase 2, porque `/CursosDocente` debe redirigir a `/cursos/disponibles` y no puede compartir nombre con esa ruta.

**Aplicado en el lote 2b:** se renombraron `encuesta.formulario`, `encuesta.store`, `encuesta.resultados`, `instructor.index`, `instructor.show`, `instructor.edit`, `instructor.update` e `instructor.subir_calificacion`, conservando URIs y métodos.

### 4.3 DNC y solicitudes

| Nombre actual | Nombre propuesto | Compatibilidad |
|---|---|---|
| `admin_solicitarcursos.index` | `solicitudes.index` | Alias temporal. |
| `negar_solicitud.update` | `solicitudes.negar` | Alias temporal. |
| `solicitarcursos.show` | `solicitudes.show` | Alias temporal. |
| `solicitarcursos.create` | `solicitudes.create` | Alias temporal. |
| `solicitarcursos.store` | `solicitudes.store` | Alias temporal. |
| `jefe_solicitarcursos.index` | `solicitudes.propias.index` | Alias temporal. |
| `solicitarcursos.destroy` | `solicitudes.destroy` | Alias retirado en fase 3; la ruta canónica se conserva. |

**Aplicado en el lote 3:** se renombraron `admin_solicitarcursos.index`, `negar_solicitud.update`, `solicitarcursos.show`, `solicitarcursos.create`, `solicitarcursos.store`, `jefe_solicitarcursos.index` y `solicitarcursos.destroy`, conservando URIs y métodos.

**Cierre de fase 3 para `solicitudes.destroy`:** se retiró el alias y se conservó la ruta canónica. La interfaz recuperada permite eliminar pendientes propias y archivar negadas; las aceptadas quedan bloqueadas. `SolicitudesArchivoHttpTest` cubre esas reglas.

### 4.4 Diplomados

| Nombre actual | Nombre propuesto | Compatibilidad |
|---|---|---|
| `diplomados.index` | Sin cambio (dashboard del módulo) | — |
| `diplomados.oferta` | `diplomados.ofertas.index` | Alias temporal. |
| `diplomados.solicitudes` | `diplomados.solicitudes.index` | Alias temporal. |
| `diplomados.solicitar_docente_oferta.store` | `diplomados.solicitudes.docente.store` | Alias temporal. |
| `diplomados.solicitar_instructor_oferta.store` | `diplomados.solicitudes.instructor.store` | Alias temporal. |
| `diplomados.curso_docente` | `diplomados.docente.cursos.index` | Alias temporal. |
| `diplomados.terminado_docente` | `diplomados.docente.cursos.terminados` | Alias temporal. |
| `diplomados.detalles_participante` | `diplomados.docente.cursos.show` | Alias temporal. |
| `diplomados.detalle` | `diplomados.cursos.show` | Alias temporal. |
| `diplomados.curso_instructor` | `diplomados.instructor.cursos.index` | Alias temporal. |
| `diplomados.terminado_instructor` | `diplomados.instructor.cursos.terminados` | Alias temporal. |
| `diplomados.detalles_instructor` | `diplomados.instructor.cursos.show` | Alias temporal. |
| `diplomados.detalle.modulo.participantes` | `diplomados.modulos.show` | Alias temporal. |
| `diplomados.actualizar.calificacion.modulo.participante` | `diplomados.calificaciones.update` | Alias temporal. |
| `diplomados.diplomados.index` | `diplomados.gestion.index` | Alias temporal. |
| `diplomados.diplomados.create` | `diplomados.gestion.create` | Alias temporal. |
| `diplomados.diplomados.store` | `diplomados.gestion.store` | Alias temporal. |
| `diplomados.diplomados.edit` | `diplomados.gestion.edit` | Alias temporal. |
| `diplomados.diplomados.update` | `diplomados.gestion.update` | Alias temporal. |
| `diplomados.diplomados.destroy` | `diplomados.gestion.destroy` | Alias temporal. |
| `diplomados.modulos.create/store/edit/update` | Sin cambio | — |
| `diplomados.solicitudes_diplomado.index` | `diplomados.solicitudes.diplomado.index` | Alias temporal. |
| `diplomados.solicitudes_aceptar_docente` | `diplomados.solicitudes.docente.aceptar` | Alias temporal. |
| `diplomados.solicitudes_negar_docente` | `diplomados.solicitudes.docente.negar` | Alias temporal. |
| `diplomados.solicitudes_aceptar_instructor` | `diplomados.solicitudes.instructor.aceptar` | Alias temporal. |
| `diplomados.solicitudes_negar_instructor` | `diplomados.solicitudes.instructor.negar` | Alias temporal. |
| `diplomados.docentes_inscritos` | `diplomados.cursos.docentes.index` | Alias temporal. |
| `diplomados.constancia` | `diplomados.constancias.show` | Alias temporal. |
| `diplomados.guardarRegistro` | `diplomados.registros.store` | Alias temporal; el JS actual usa este nombre. |
| `guardar.numero.registro` | Eliminado | La ruta duplicada `/guardar-numero-registro` fue retirada en el lote 4b. |

**Aplicado en el lote 4a:** se renombraron `diplomados.oferta`, `diplomados.curso_docente`, `diplomados.terminado_docente`, `diplomados.detalles_participante`, `diplomados.detalle`, `diplomados.curso_instructor`, `diplomados.terminado_instructor`, `diplomados.detalles_instructor`, `diplomados.detalle.modulo.participantes`, `diplomados.actualizar.calificacion.modulo.participante`, `diplomados.docentes_inscritos` y `diplomados.constancia`, conservando URIs y métodos. Se actualizaron los consumidores en controladores, vistas y navegación de diplomados.

**Aplicado en el lote 4b:** se renombraron la gestión de diplomados, las solicitudes internas y el registro de números. Se eliminó la ruta duplicada `/guardar-numero-registro` y su nombre `guardar.numero.registro`; ahora existe solo `diplomados.registros.store` sobre `POST /diplomados/guardar-registro`.

### 4.5 Capacitación externa

| Nombre actual | Nombre propuesto | Compatibilidad |
|---|---|---|
| `externa.index` | Sin cambio (dashboard del módulo) | — |
| `externa.formulario` | `externa.registros.create` | Alias temporal. |
| `externa.store` | `externa.registros.store` | Alias temporal. |
| `externa.mis_capacitaciones` | `externa.registros.propios.index` | Alias temporal. |
| `externa.destroy` | `externa.registros.destroy` | Alias temporal. |
| `externa.datos` | `externa.registros.index` | Alias temporal. |
| `externa.filtrar` | `externa.registros.filtrar` | Alias temporal. |
| `externa.actualizar.status` | `externa.registros.actualizar_status` | Alias temporal. |
| `externa.actualizar.folio` | `externa.registros.actualizar_folio` | Alias temporal. |
| `externa.actualizarDatos` | `externa.registros.actualizar_datos` | Alias temporal. |
| `externa.constancia` | `externa.constancias.show` | Alias temporal. |
| `capacitacionesext.*` | Aliases legacy de `externa.*` | Retirados en fase 3 al confirmar ausencia de enlaces externos. |

**Aplicado en el lote 5 de URIs:** las rutas vigentes usan `/externa/registros/...` y `/externa/constancias/{registro}`; durante la fase 2 las URIs `/externa/formulario`, `/externa/datos`, `/externa/filtrar`, `/externa/constancia/{registro}`, `/externa/actualizar-*` y todo `/capacitacionesext/...` quedaron como aliases legacy con redirección 301 o con la misma acción. **Cierre fase 3:** todos esos aliases se retiraron; el inventario final solo conserva `externa.*`.

### 4.6 Cuenta, sesión, periodos, departamentos y verificación

| Grupo | Decisión |
|---|---|
| `GET /` | Nombre `home`; URI sin cambio. Se usa en redirecciones de salida. |
| `inicio`, `login`, `logout`, `password.*`, `verification.*`, `profile.*` | Sin cambio. Son contratos de Laravel y de los correos. |
| `POST /login`, `POST /confirm-password` | Sin nombre actualmente. Opcional: `login.store` y `password.confirm.store`; no es necesario para la transición. |
| `periodos.*`, `departamentos.*` | Sin cambio. Ya usan recurso y parámetros correctos. |
| `documentacion.index` | Sin cambio. |
| `verificacion.constancia`, `.reconocimiento`, `.diploma`, `.general` | Sin cambio. URLs públicas impresas en documentos. |
| `/api/user` | Fuera de alcance; opcionalmente se le puede dar nombre `api.user`, pero no es necesario. |

## 5. Normalización de URIs (Nivel A)

Estas son las URIs que cambiaron en la normalización Nivel A. Las rutas que solo cambian de nombre conservaron su URI original. Todas las URIs antiguas listadas se mantuvieron como compatibilidad durante la fase 2 y **se retiraron en la fase 3**; la columna “URI propuesta” es la URI canónica vigente. Los contratos públicos, de framework o de infraestructura no se normalizaron.

| URI actual | URI propuesta | Estrategia |
|---|---|---|
| `/Cursos` | `/cursos` | Redirección 301 para GET; alias para POST. |
| `/Curso/{curso}` | `/cursos/{curso}` | Redirección 301 para GET; alias para PUT/DELETE. |
| `/CursoIniciar/{curso}` | `/cursos/{curso}/iniciar` | Alias de misma acción (PUT). |
| `/CursoTerminar/{curso}` | `/cursos/{curso}/terminar` | Alias de misma acción (PUT). |
| `/CursoParticipante` | `/inscripciones` | Alias de misma acción (POST). |
| `/CursoParticipante/{participanteInscrito}` | `/inscripciones/{participante}` | Alias de misma acción (DELETE). |
| `/CursosCursando` | `/cursos/cursando` | Redirección 301. |
| `/CursosDisponibles` | `/cursos/disponibles` | Redirección 301. |
| `/CursosDocente` | `/cursos/disponibles` | Redirección 301; es duplicado funcional. |
| `/CursosTerminados` | `/cursos/terminados` | Redirección 301. |
| `/CursoTerminado/{id}` | `/cursos/terminados/{curso}` | Redirección 301. |
| `/EditarCurso/{id}` | `/cursos/{curso}/edit` | Redirección 301. |
| `/RegistrarCurso/{id}` | `/cursos/registrar/{solicitud}` | Redirección 301; el rediseño REST queda para Nivel B. |
| `/MisSolicitudes` | `/solicitudes/propias` | Redirección 301. |
| `/SolicitarCursos` (GET) | `/solicitudes/create` | Redirección 301. |
| `/SolicitarCursos` (POST) | `/solicitudes` | Alias de misma acción (POST). |
| `/SolicitudCurso/{id}` | `/solicitudes/{solicitud}` | Redirección 301. |
| `/Solicitudes` | `/solicitudes` | Redirección 301. |
| `/usuario/editar/{id}` | `/usuarios/{usuario}/edit` | Redirección 301. |
| `/usuario/{id}/Activar` | `/usuarios/{usuario}/activar` | Alias de misma acción (PUT). |
| `/usuarios/datos/{id}` | `/usuarios/{usuario}` | Redirección 301. |
| `/encuesta/{curso_id}` | `/encuestas/{curso}` | Redirección 301. |
| `/encuesta` | `/encuestas` | Alias de misma acción (POST). |
| `/encuestas/resultados/{curso_id}` | `/encuestas/{curso}/resultados` | Redirección 301. |
| `/curso/{curso_id}/pdf` | `/cursos/{curso}/pdf` | Redirección 301. |
| `/curso/{curso_id}/constancia/{participante_id}` | `/cursos/{curso}/constancias/{participante}` | Redirección 301. |
| `/curso/{curso_id}/reconocimiento-instructor/{instructor_id}` | `/cursos/{curso}/reconocimientos/instructor/{instructor}` | Redirección 301. |
| `/curso/{curso_id}/subir-ficha-tecnica` | `/cursos/{curso}/ficha-tecnica` | Alias de misma acción (POST). |
| `/admin/entregar-calificacion/{id}` | `/cursos/{curso}/calificaciones/entregar` | Redirección 301; la ruta canónica usa `PUT` desde el 2026-12-19 y `GET` no modifica estado. |
| `/admin/devolver-calificacion/{id}` | `/cursos/{curso}/calificaciones/devolver` | Redirección 301; la ruta canónica usa `PUT` desde el 2026-12-19 y `GET` no modifica estado. |
| `/instructor/curso/{id}` | `/instructor/cursos/{curso}` | Redirección 301. |
| `/instructor/calificar/{id}` | `/instructor/calificaciones/{inscripcion}/edit` | Redirección 301. |
| `/instructor/calificar/{cursos_participante}` | `/instructor/calificaciones/{inscripcion}` | Alias de misma acción (PUT). |
| `/instructor/subir-calificacion/{id}` | `/instructor/cursos/{curso}/calificaciones/subir` | Redirección 301; la ruta canónica usa `PUT` desde el 2026-12-19 y `GET` no modifica estado. |
| `/diplomados/oferta` | `/diplomados/ofertas` | Redirección 301. |
| `/diplomados/diplomados` | `/diplomados/gestion` | Redirección 301 para GET; alias para POST/PUT/DELETE. |
| `/diplomados/diplomados/crear` | `/diplomados/gestion/create` | Redirección 301. |
| `/diplomados/diplomados/{id}/editar` | `/diplomados/gestion/{diplomado}/edit` | Redirección 301. |
| `/diplomados/modulos/crear/{id}` | `/diplomados/modulos/create/{diplomado}` | Redirección 301. |
| `/diplomados/modulos/{id}/editar` | `/diplomados/modulos/{modulo}/edit` | Redirección 301. |
| `/diplomados/detalle/{id}` | `/diplomados/cursos/{diplomado}` | Redirección 301. |
| `/diplomados/detalle/participante/{id}` | `/diplomados/docente/cursos/{diplomado}` | Redirección 301. |
| `/diplomados/detalle/instructor/{id}` | `/diplomados/instructor/cursos/{diplomado}` | Redirección 301. |
| `/diplomados/modulo/detalle/{modulo}` | `/diplomados/modulos/{modulo}` | Redirección 301. |
| `/diplomados/en-curso/docente` | `/diplomados/docente/cursos` | Redirección 301. |
| `/diplomados/terminados/docente` | `/diplomados/docente/cursos/terminados` | Redirección 301. |
| `/diplomados/en-curso/instructor` | `/diplomados/instructor/cursos` | Redirección 301. |
| `/diplomados/terminados/instructor` | `/diplomados/instructor/cursos/terminados` | Redirección 301. |
| `/diplomados/calificar/participante` | `/diplomados/calificaciones` | Alias de misma acción (POST). |
| `/diplomados/docentes-inscritos/{id}` | `/diplomados/cursos/{diplomado}/docentes` | Redirección 301. |
| `/diplomados/constancia/{diplomado_id}/{participante_id}/{tipo}` | `/diplomados/constancias/{diplomado}/{participante}/{tipo}` | Redirección 301. |
| `/diplomados/solicitudes/{id}` | `/diplomados/solicitudes/{diplomado}` | Sin cambio de estructura; solo parámetro explícito. |
| `/diplomados/solicitar-docente/{diplomado}` | `/diplomados/solicitudes/docente/{diplomado}` | Alias de misma acción (POST). |
| `/diplomados/solicitar-instructor/{diplomado}` | `/diplomados/solicitudes/instructor/{diplomado}` | Alias de misma acción (POST). |
| `/diplomados/solicitud-docente/aceptar/{id}` | `/diplomados/solicitudes/docente/{solicitud}/aceptar` | Alias de misma acción (PUT). |
| `/diplomados/solicitud-docente/negar/{id}` | `/diplomados/solicitudes/docente/{solicitud}/negar` | Alias de misma acción (PUT). |
| `/diplomados/solicitud-instructor/aceptar/{id}` | `/diplomados/solicitudes/instructor/{solicitud}/aceptar` | Alias de misma acción (PUT). |
| `/diplomados/solicitud-instructor/negar/{id}` | `/diplomados/solicitudes/instructor/{solicitud}/negar` | Alias de misma acción (PUT). |
| `/diplomados/guardar-registro` | `/diplomados/registros` | Alias de misma acción (POST). |
| `/guardar-numero-registro` | `/diplomados/registros` | Alias de compatibilidad. |
| `/externa/formulario` | `/externa/registros/create` | Redirección 301. |
| `/externa/store` | `/externa/registros` | Alias de misma acción (POST). |
| `/externa/mis-capacitaciones` | `/externa/registros/propios` | Redirección 301. |
| `/externa/eliminar/{id}` | `/externa/registros/{registro}` | Alias de misma acción (DELETE). |
| `/externa/datos` | `/externa/registros` | Redirección 301. |
| `/externa/filtrar` | `/externa/registros/filtrar` | Redirección 301. |
| `/externa/actualizar-status/{id}` | `/externa/registros/{registro}/actualizar-status` | Alias de misma acción (PUT). |
| `/externa/actualizar-folio/{id}` | `/externa/registros/{registro}/actualizar-folio` | Alias de misma acción (PUT). |
| `/externa/actualizar-datos/{id}` | `/externa/registros/{registro}/actualizar-datos` | Alias de misma acción (POST). |
| `/externa/constancia/{id}` | `/externa/constancias/{registro}` | Redirección 301. |

**No se normalizan en esta tabla:** `/verificar-*`, `/inicio`, `/login`, `/logout`, `/profile`, `/password`, `/forgot-password`, `/reset-password/*`, `/verify-email*`, `/confirm-password`, `/`, `/api/user`. Son contratos públicos, de framework o de infraestructura.

## 6. Casos especiales

### 6.1 Duplicados y aliases

| Caso | Decisión y cierre |
|---|---|
| `GET /Cursos` declarado dos veces | Eliminada la segunda declaración en la fase 0; `route:list` muestra una sola. |
| `/CursosDocente` y `/CursosDisponibles` | Se canonizó `/cursos/disponibles` y `/CursosDocente` se conservó como redirección 301 durante la fase 2; retirado en la fase 3 al no haber enlaces externos. |
| Nueve pares `externa.*` / `capacitacionesext.*` | Se canonizó `externa.*` y se actualizaron las vistas; los aliases `capacitacionesext.*` y las URIs antiguas se retiraron en la fase 3. |
| `/diplomados/guardar-registro` y `/guardar-numero-registro` | Se canonizó `diplomados.registros.store` y se actualizó el JS; `/guardar-numero-registro` y `guardar.numero.registro` se retiraron en la fase 3. |

### 6.2 Rutas sin referencia literal detectada

La tabla registra la clasificación de la auditoría inicial y su resolución al cierre de la fase 3:

| Ruta | Nombre | Resolución |
|---|---|---|
| `DELETE /SolicitarCursos/{id}` | `solicitarcursos.destroy` | El alias se retiró en la fase 3. La ruta canónica `DELETE /solicitudes/{solicitud}` (`solicitudes.destroy`) se conserva para que un jefe de departamento elimine una solicitud propia; la interfaz recuperada ofrece `Eliminar` en pendientes propias y `Archivar` en negadas propias, y bloquea las aceptadas. `SolicitudesArchivoHttpTest` y `RutasCanonicasTest` cubren la ruta y sus reglas. |
| `GET /capacitacionesext` | `capacitacionesext.index` | Alias retirado en fase 3. |
| `PUT /capacitacionesext/actualizar-folio/{id}` | `capacitacionesext.actualizarFolio` | Alias retirado en fase 3. |
| `PUT /capacitacionesext/actualizar-status/{id}` | `capacitacionesext.actualizarStatus` | Alias retirado en fase 3. |
| `GET /capacitacionesext/crear` | `capacitacionesext.create` | Alias retirado en fase 3. |
| `POST /guardar-numero-registro` | `guardar.numero.registro` | Alias retirado en fase 3. |
| `GET /reset-password/{token}` | `password.reset` | Framework/correo; conservado y congelado. |
| `GET /verificar-diploma/{numero}` | `verificacion.diploma` | QR/impresos; conservado y congelado. |
| `GET /verify-email` | `verification.notice` | Framework; conservado y congelado. |
| `GET /verify-email/{id}/{hash}` | `verification.verify` | Framework/correo; conservado y congelado. |

Tras la fase 3, las únicas rutas con nombre sin referencia literal son `password.reset`, `verification.notice` y `verification.verify`; también carecen de nombre y referencia `POST /login`, `POST /confirm-password` y `GET /api/user`.

### 6.3 URLs públicas de verificación

`verificacion.general`, `verificacion.constancia` y `verificacion.reconocimiento` se usan para generar los QR de constancias y reconocimientos. `verificacion.diploma` también es pública. Estas rutas:

- conservan nombre y URI;
- se cubren con pruebas de que el QR generado resuelve;
- si alguna vez cambian, la URL anterior debe quedar como redirección permanente, no eliminarse.

### 6.4 Redirecciones literales y enlaces fijos

| Referencia actual | Ubicación | Cambio propuesto |
|---|---|---|
| `redirect('/inicio')` | `routes/web.php` | `redirect()->route('inicio')`. |
| `RouteServiceProvider::HOME = '/inicio'` | `app/Providers/RouteServiceProvider.php` | Se conserva `/inicio` como ruta estable; documentar que es contrato de destino de autenticación. |
| `Redirect::to('/')` | `ProfileController.php` | `Redirect::route('home')` después de nombrar `/` como `home`. |
| `redirect('/')` | `AuthenticatedSessionController.php` | `redirect()->route('home')` o `redirect()->route('login')`, según el flujo. |
| `href="/"` | `resources/views/validacion/folio-invalido.blade.php` | `href="{{ route('home') }}"`. |

### 6.5 `routeIs('dashboard')`

Hay siete comparaciones `routeIs('dashboard')` en el menú principal y su versión móvil, pero no existe una ruta `dashboard`. Es un defecto de estado activo, no de destino. Se corrige en la fase 0, asignando a cada enlace su propia ruta:

| Enlace | `routeIs` propuesto |
|---|---|
| Inicio | `routeIs('inicio')` |
| Registrar usuario | `routeIs('register_user')` (o su canónico posterior) |
| Mis solicitudes (jefe) | `routeIs('jefe_solicitarcursos.*')` |
| Cursos docente | `routeIs('docente_cursos.*')` |
| Crear periodo | `routeIs('periodos.create')` |
| Listar periodos | `routeIs('periodos.*')` |

En fase 1, estos `routeIs` se actualizan de nuevo si el nombre de la ruta cambia.

### 6.6 Autorización de los alias legacy

Los alias de compatibilidad de usuarios, solicitudes DNC y cursos se declararon originalmente solo bajo `auth`. Eso los volvía más permisivos que sus rutas vigentes: **20 de 26** permitían a cualquier usuario autenticado llegar a acciones que la ruta canónica restringe por rol.

Corregido el 2026-12-08 sin cambiar URIs, métodos ni nombres de ruta. Cada bloque de `routes/web.php` replica el middleware de su destino:

| Alias legacy | Ruta vigente | Control de acceso |
|---|---|---|
| `legacy.usuarios.edit`, `legacy.usuarios.activar`, `legacy.usuarios.desactivar` | `usuarios.edit`, `.activar`, `.desactivar` | `admin`, `CAD` |
| `legacy.usuarios.show` | `usuarios.show` | `admin`, `CAD`, `Jefe departamento`, `Subdirector Academico` |
| `legacy.solicitudes.index`, `legacy.solicitudes.negar` | `solicitudes.index`, `.negar` | `admin`, `CAD` |
| `legacy.solicitudes.show` | `solicitudes.show` | `Jefe departamento`, `admin`, `CAD` |
| `legacy.solicitudes.create`, `legacy.solicitudes.propias`, `legacy.solicitudes.destroy` | `solicitudes.create`, `.propias.index`, `.destroy` | `Jefe departamento` |
| `legacy.cursos.index`, `legacy.cursos.show` | `cursos.index`, `cursos.show` | `admin`, `CAD`, `Jefe departamento`, `Subdirector Academico` |
| `legacy.cursos.edit`, `.create`, `.store`, `.update`, `.terminar`, `.iniciar`, `.destroy` | `cursos.edit`, `.create`, `.store`, `.update`, `.terminar`, `.iniciar`, `.destroy` | `admin`, `CAD` |
| `legacy.cursos.cursando`, `.disponibles`, `.docente`, `.terminados`, `.terminados.show`, `legacy.inscripciones.store`, `.destroy` | Consulta propia e inscripción | Solo sesión autenticada |

**Consecuencia observable:** `GET /SolicitarCursos` y `GET /MisSolicitudes` pasan a exigir `Jefe departamento`. Antes iniciaban la redirección para cualquier sesión, pero el destino ya negaba al resto de los roles; no se pierde una acción real.

**Regla adoptada:** un alias nunca puede ser más permisivo que su ruta vigente. La prueba `Tests\Feature\Rutas\AutorizacionAliasLegacyTest` comparó ambos middleware y recorrió una denegación por alias restringido durante la fase 2; se retiró junto con los aliases en la fase 3 y los guardarraíles actuales viven en `tests/Feature/Rutas`.

## 7. Estrategia de compatibilidad

### 7.1 Matriz de decisión

| Tipo de ruta | Cambio de nombre | Cambio de URI | Estrategia |
|---|---|---|---|
| Interna con referencias literales completas | Atómico | Alias/redirección | Actualizar todas las referencias en el mismo PR; conservar el nombre/URI anterior una release. |
| Interna sin referencias literales | Alias | Alias/redirección | Telemetría; retirar tras 60 días sin accesos y confirmación funcional. |
| Pública GET (QR, verificación) | No cambiar | No cambiar | Congelar; si cambia, redirección 301 permanente. |
| Autenticación/correo | No cambiar | No cambiar | Contrato de Laravel; pruebas de correo. |
| No-GET (POST/PUT/PATCH/DELETE) | Alias | Alias de misma acción | No usar redirección: se pierde cuerpo/método. Retirar después de actualizar consumidores. |
| API | Fuera de alcance | Fuera de alcance | Versionado aparte si algún día se abre a terceros. |

### 7.2 Implementación de aliases

**Corrección técnica (2026-12-05):** la estrategia original de registrar dos definiciones con el mismo método y URI **no funciona en Laravel 10**. `RouteCollection::add()` guarda una sola ruta por método + URI y `refreshNameLookups()` reconstruye la lista de nombres desde las rutas vigentes, de modo que el nombre canónico desaparece y solo sobrevive el último registrado. Verificado con `route:list` y con `Route::has()`.

Opciones viables para alias solo de nombre:

| Opción | Cuándo usarla |
|---|---|
| Actualizar todos los consumidores en el mismo cambio | Consumidores internos y sin referencias dinámicas. Es la opción aplicada en el lote 1. |
| Resolvedor explícito de alias (extensión del generador de URLs con `config/rutas-compatibilidad.php`) | Consumidor externo o dinámico que no se puede actualizar. Requiere prueba propia. |
| Mantener el nombre anterior como único nombre | Solo si todavía no se puede migrar al canónico; no permite ambos a la vez. |

No se deben duplicar definiciones de ruta con la misma URI: ensucian `route:list` y el nombre canónico termina descartado.

Para URIs GET: una ruta de redirección permanente. Si la URL antigua llevaba filtros o paginación, la redirección debe preservar el query string (`redirect()->route('...', request()->query(), 301)` o `withQueryString()`), no solo la ruta base.

```php
Route::permanentRedirect('/CursosTerminados', '/cursos/terminados');
```

Para URIs no-GET: no redirigir; mantener una definición alias con el mismo método y acción hasta que los consumidores migren.

**Regla:** toda definición duplicada debe compartir middleware y acción. Si no, no es un alias: es una ruta distinta y debe revisarse aparte.

### 7.3 Telemetría de rutas legacy

**No implementada en esta transición:** la fase 3 se ejecutó sin telemetría ni ventana de 60 días porque la plataforma nunca estuvo en producción y no había QR ni enlaces públicos apuntando a aliases. El siguiente diseño quedó como referencia para futuras compatibilidades.

Diseño previsto: agregar un middleware global que registre el nombre y la URI de las rutas marcadas como legacy en `config/rutas-compatibilidad.php`.

```php
// config/rutas-compatibilidad.php
return [
    // Aliases solo de nombre: se validan con escaneo estático y pruebas.
    'route_names' => [
        'cursos_terminados.index' => 'cursos.terminados.index',
        'capacitacionesext.store' => 'externa.registros.store',
        // ...
    ],

    // Aliases de URI: se pueden observar en la telemetría.
    'uris' => [
        '/CursosTerminados' => '/cursos/terminados',
        '/capacitacionesext' => '/externa/registros',
        // ...
    ],
];
```

El registro debe guardar solo nombre de ruta, URI, fecha y origen técnico; evitar datos personales.

La telemetría es especialmente útil para **aliases de URI**: la URL antigua es observable y distingue el tráfico legacy. En aliases **solo de nombre**, donde la URI es la misma, la telemetría no permite saber qué nombre generó el enlace; para esos casos la evidencia es el escaneo estático, las pruebas y la ventana de compatibilidad.

### 7.4 Criterio de retiro

Un alias se retira cuando se cumplen estas condiciones:

1. Si es alias de URI, no registra accesos en la ventana acordada (propuesta: 60 días o una release completa). Para un alias solo de nombre, este criterio no aplica.
2. No hay referencias literales en el repositorio.
3. El responsable funcional confirma que no hay enlaces externos, correos o documentos pendientes.

Si alguna condición no se cumple, el alias se conserva y se documenta.

**Excepción aplicada en la fase 3:** al confirmar que la plataforma nunca estuvo en producción y que no había QR ni enlaces publicados (notas del 9 de diciembre en `docs/aclaraciones-vocabulario.md`), se retiraron los aliases sin ventana de 60 días ni telemetría. Se verificó la ausencia de referencias en `app/` y `resources/`, se actualizaron pruebas y documentación, y los guardarraíles impiden que las URIs retiradas reaparezcan.

## 8. Fases de ejecución

### Fase 0 — Preparación e higiene (1 semana)

**Estado:** cerrada. `route:cache` funciona en el contenedor y la suite de rutas pasa en SQLite en memoria.

**Nota de aislamiento:** `phpunit.xml` usa `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:` también en `$_SERVER`, porque el contenedor exporta variables de MySQL que Laravel prioriza. Antes, `RefreshDatabase` podía ejecutar `migrate:fresh` sobre la base MySQL de desarrollo. La suite nunca debe usarse para reconstruir la base local; para una instalación limpia se ejecutan `php artisan migrate --force` y `php artisan db:seed`, con `DemoSeeder` y `PruebasSeeder` como ejecuciones explícitas y separadas según su entorno.

**Deuda externa detectada y resuelta:** las pruebas heredadas de Breeze (`EmailVerificationTest`, `RegistrationTest` y `ProfileTest`) asumían el esquema original (`name`, `email_verified_at`) y rutas o registro público que esta aplicación ya no conserva. El 2026-12-18 se actualizaron a la aplicación real y la suite completa pasa. El criterio de fase 0 sigue validándose con `php artisan test tests/Feature/Rutas`.

**Objetivo:** dejar una base confiable y corregir defectos que no cambian contratos.

**Especificación BDD:** [`features/plan/transicion-rutas.feature`](../features/plan/transicion-rutas.feature).

Tareas:

- Regenerar la línea base con `php artisan route:list --json` y guardar una fixture de invariantes.
- Agregar pruebas de invariantes: nombres únicos, sin URIs con mayúsculas, sin duplicados método+URI, rutas públicas presentes.
- Agregar un escaneo estático de `route('...')` y `routeIs('...')` para detectar nombres inexistentes.
- Corregir las siete comparaciones `routeIs('dashboard')`.
- Reemplazar redirecciones literales `/inicio` y `/` por rutas nombradas.
- Corregir el `href="/"` de `folio-invalido.blade.php`.
- Eliminar la declaración duplicada de `/Cursos`.
- Convertir los closures de `/`, `/externa`, `/diplomados` y `/api/user` a acciones de controlador para habilitar `route:cache`.
- Agregar pruebas de humo por módulo: al menos un GET autenticado por área y una prueba de autorización por rol.

**Salida:** PR de higiene, sin renombres ni cambios de URI.  
**Criterio de cierre:** `route:list` conserva las 138 rutas propias y las 4 de infraestructura (142 en total), las pruebas pasan y no hay cambios de contrato.

### Fase 1 — Nombres canónicos (2 a 3 semanas)

**Objetivo:** que todo el código interno use nombres canónicos, sin cambiar todavía las URIs.

Orden de lotes:

1. Usuarios, periodos y departamentos. **Aplicado:** solo usuarios requería renombres; periodos y departamentos ya eran canónicos. Se actualizaron consumidores y no se dejaron alias de nombre (ver 7.2).
2. Cursos internos, instructor y encuestas. **Aplicado:** lote 2a (cursos internos) y 2b (instructor y encuestas).
3. DNC y solicitudes. **Aplicado.**
4. Diplomados. **Aplicado:** navegación, gestión, solicitudes internas, registro y constancias.
5. Capacitación externa.
6. Verificación y autenticación: solo pruebas y congelamiento.

Por cada lote:

- Introducir el nombre canónico.
- Actualizar todas las referencias `route()` y `routeIs()` del lote.
- Conservar alias legacy cuando exista riesgo externo o dinámico.
- Actualizar el estado activo de los menús.
- Ejecutar el escaneo estático y las pruebas de humo.

**Salida:** nombres canónicos en definiciones y consumidores; aliases declarados y probados.  
**Criterio de cierre:** no quedan referencias literales a nombres legacy en el código interno; cada alias tiene una prueba y una entrada en la configuración de compatibilidad.

### Fase 2 — Normalización de URIs (2 a 3 semanas)

**Objetivo:** aplicar la tabla de la sección 5, módulo por módulo.

Por cada lote:

- Cambiar la URI canónica y los nombres de parámetros.
- Ajustar firmas de controlador y *route model binding* si aplica.
- Agregar redirección 301 para GET antiguos o alias de misma acción para no-GET.
- Actualizar pruebas de la acción.
- Verificar que los enlaces internos siguen funcionando (ya usan nombres, no URIs).

**Salida:** URIs normalizadas con compatibilidad.  
**Criterio de cierre:** las URLs antiguas siguen resolviendo; las nuevas son canónicas; no hay 404 en los recorridos documentados.

**Cierre funcional del lote 1 (usuarios y DNC):** validado con `tests/Feature/Rutas/CompatibilidadFaseDosTest.php`: 301 con parámetros y query string, activar/desactivar legacy y canónico, negar DNC legacy/canónico y eliminación legacy. Suite completa de rutas: 25 pruebas y 823 aserciones aprobadas; `route:cache` y `route:clear` exitosos.

**Cierre funcional del lote 2 (cursos):** URIs canónicas aplicadas para índice, detalle, disponibilidad, cursando, terminados, alta, edición y acciones de iniciar/terminar/eliminar. Compatibilidad GET 301 con parámetros y query string, y aliases no-GET separados. Suite completa de rutas: 27 pruebas y 949 aserciones aprobadas; `route:cache` y `route:clear` exitosos.

**Cierre de autorización de aliases (2026-12-08):** los 26 alias de la fase 2 se agruparon con el mismo middleware de su ruta vigente. `AutorizacionAliasLegacyTest` valida la paridad de roles, la denegación con un rol ajeno y la continuidad de los alias de consulta propia. Suite de base de datos y rutas: 53 pruebas y 1248 aserciones; `route:cache` y `route:clear` exitosos.

### Fase 3 — Retiro de aliases y limpieza (1 semana + ventana de 60 días)

**Estado:** cerrada el 2026-12-18 (`0c553aa`, `76efc54`). No se requirió ventana de observación ni telemetría por la excepción documentada en la sección 7.4.

**Objetivo:** retirar la deuda temporal con evidencia.

Tareas:

- Revisar la telemetría de aliases (sustituida por la evidencia de no-producción y ausencia de enlaces públicos).
- Retirar los que cumplan el criterio de la sección 7.4.
- Eliminar las declaraciones duplicadas que ya no tengan consumidores.
- Confirmar el estado de las diez rutas sin referencia literal.
- Actualizar `docs/auditoria-rutas.md` y `docs/inventario-rutas.csv`.
- Actualizar la documentación operativa y los escenarios BDD afectados.

**Ejecutado:** se retiraron los 88 aliases `legacy.*` (81 URIs únicas), los 51 métodos públicos `*Legacy` y los 5 helpers privados `redirectLegacy`; se eliminó `AutorizacionAliasLegacyTest` y se sustituyó `CompatibilidadFaseDosTest` por `RutasCanonicasTest` y `RutasRetiradasTest`; `InvariantesRutasTest` pasó a exigir cero URIs con mayúsculas y se retiró la fixture de línea base. El inventario final tiene 130 rutas propias (134 con infraestructura), 0 nombres `legacy.*`, 0 URIs con mayúsculas y 0 duplicados. `php artisan route:cache` y `route:clear` funcionan en el contenedor; al cierre del lote semántico del 2026-12-18 la suite completa tenía 190 pruebas aprobadas y 1952 aserciones, y al cierre de preproducción del 2026-12-19 queda en 219 pruebas aprobadas y 2279 aserciones, una vez actualizadas las pruebas Breeze a la aplicación real.

**Criterio de cierre:** no quedan aliases sin justificación; el inventario refleja el estado final; las pruebas pasan.

### Fase 4 — Guardarraíles (continuo)

**Estado:** base en vigor. Los guardarraíles de rutas ya están en `tests/Feature/Rutas` (`InvariantesRutasTest`, `ReferenciasRutasTest`, `RenombresRutasTest`, `RutasRetiradasTest`, `RutasCanonicasTest` y `HumoModulosTest`), junto con `route:cache` validado en contenedor.

- Regla de revisión: toda ruta nueva debe seguir la convención.
- Prueba de convención de nombres (regex) y de parámetros.
- Prueba de referencias estáticas.
- Snapshot de rutas críticas.
- CI: `.github/workflows/validacion.yml` ejecuta la suite, `route:cache` y caché de vistas. Su YAML se validó localmente y el primer run remoto se completó el 2026-12-21 (run `50914872762`, tres jobs en verde).
- Regeneración periódica de la auditoría.

## 9. Pruebas y validación

### 9.1 Pruebas automáticas mínimas

| Prueba | Qué verifica |
|---|---|
| Invariantes de rutas | Nombres únicos, sin mayúsculas en URIs, sin duplicados método+URI. |
| Referencias estáticas | Todo `route('x')` y `routeIs('x')` literal apunta a una ruta o patrón existente. |
| Aliases / compatibilidad histórica | No existe ningún nombre `legacy.*`; las URIs retiradas no reaparecen y los mapas históricos apuntan a rutas existentes. |
| Rutas públicas | `/verificar-*`, `/inicio`, `/login`, `/password/*` siguen resolviendo. |
| Humo por módulo | Un GET autenticado por área devuelve 200/302 y no 500. |
| Autorización | Los roles siguen restringiendo las mismas rutas que antes. |
| Correos | Verificación y restablecimiento siguen generando URLs válidas. |
| `route:cache` | La aplicación puede cachear rutas (requiere eliminar closures). |

### 9.2 Comandos de verificación

```bash
php artisan route:list --json
php artisan route:list --except-vendor
php artisan test
php artisan route:cache
php artisan route:clear
```

`route:cache` se valida dentro del contenedor (`docker compose exec -T app php artisan route:cache`), donde sí existe `DOMDocument` y los permisos de `storage/logs`. En el host puede fallar por esas carencias; no debe asumirse que el fallo local es del código.

Las pruebas de rutas se ejecutan contra SQLite en memoria. Las pruebas Auth/Profile se actualizaron al esquema actual; para ejecutar exclusivamente los guardarraíles de rutas se usa:

```bash
docker compose exec -T app php artisan test tests/Feature/Rutas
```

### 9.3 Criterios de aceptación (Gherkin)

```gherkin
# language: es
Característica: Transición de rutas sin romper consumidores

  Escenario: Un enlace interno usa el nombre canónico
    Dado que una vista fue actualizada a la convención
    Cuando se abre la vista
    Entonces el enlace se genera con el nombre canónico
    Y apunta a la URI canónica

  Escenario: Una URL pública anterior sigue resolviendo
    Dado que un documento impreso contiene una URL de verificación anterior
    Cuando se consulta esa URL
    Entonces se muestra la verificación o se redirige de forma permanente
    Y no se devuelve un error 404

  Escenario: Un alias legacy se retira con evidencia
    Dado que la plataforma no está en producción
    Y no existen enlaces públicos ni referencias literales al alias
    Cuando se elimina
    Entonces las pruebas de invariantes y de referencias pasan
    Y la URI retirada deja de resolver

  Escenario: Un formulario no-GET no pierde su cuerpo
    Dado que un formulario envía una operación POST, PUT o DELETE a una URI anterior
    Cuando se procesa la solicitud
    Entonces la acción se ejecuta con el mismo método y cuerpo
    Y no se usa una redirección que los descarte
```

## 10. Riesgos y mitigaciones

| Riesgo | Probabilidad | Impacto | Mitigación |
|---|---|---|---|
| Romper QR o enlaces impresos | Media | Alto | Congelar verificación; redirecciones permanentes; pruebas de QR. |
| Romper correos de verificación o reset | Baja | Alto | No renombrar rutas de Laravel; pruebas de correo existentes. |
| Perder cuerpo en POST/PUT/DELETE | Media | Alto | No redirigir no-GET; usar alias de misma acción. |
| Referencias dinámicas no detectadas | Media | Medio | Telemetría de aliases (no aplicada por no haber producción); no borrar por ausencia de grep sin verificación funcional. |
| Alterar autorización sin querer | Media | Alto | Cambios de autorización en PR propio; pruebas por rol en `RutasCanonicasTest` y guardarraíles de rutas. |
| Romper route model binding | Media | Medio | Cambiar parámetros por ruta, con prueba de la acción. |
| Duplicar rutas y ensuciar `route:list` | Media | Bajo | Limitar aliases a casos justificados; retirarlos en fase 3. |
| Pruebas insuficientes | Alta | Alto | Fase 0 agrega humo por módulo antes de renombrar. |
| `route:cache` sigue fallando | Media | Medio | Convertir closures; validar en CI. |
| Cambios de rutas mezclados con negocio | Media | Alto | Un PR por lote y por tipo de cambio. |

## 11. Decisiones que requieren aprobación

Las decisiones 1 a 9 se aprobaron y ejecutaron en las fases 0 a 3. La decisión 10 (telemetría) no se implementó porque la plataforma nunca estuvo en producción y no existían enlaces públicos que observar; queda como práctica para futuras compatibilidades.

1. **Convención de nombres:** `área.recurso.acción`, minúsculas y `snake_case` en segmentos. Recomendado.
2. **Convención de URIs:** minúsculas, `kebab-case`, recursos en plural. Recomendado.
3. **Alcance:** solo Nivel A en esta transición; Nivel B como backlog. Recomendado.
4. **Ventana de compatibilidad:** 60 días o una release completa. Recomendado (excepción documentada en la fase 3).
5. **Duplicado de cursos:** conservar `/cursos/disponibles` como canónico y `/CursosDocente` como redirección. Recomendado (redirección retirada en fase 3).
6. **Aliases de capacitación externa:** conservar `capacitacionesext.*` hasta actualizar vistas y confirmar enlaces externos. Recomendado (retirados en fase 3).
7. **Autenticación:** no renombrar rutas de Laravel. Recomendado.
8. **Verificación pública:** congelar nombres y URIs; solo pruebas y redirecciones si alguna vez cambian. Recomendado.
9. **Closures:** convertir los tres closures a controladores para habilitar `route:cache`. Recomendado.
10. **Telemetría:** registrar nombre, URI y fecha; no almacenar datos personales. Recomendado (no aplicado en esta transición).

## 12. Primer paso concreto

El primer PR corresponde a la fase 0 y **ya fue ejecutado** (`fc7a4ae`, `8e00a7a`):

- eliminar la declaración duplicada de `/Cursos`;
- corregir las siete comparaciones `routeIs('dashboard')`;
- reemplazar las redirecciones literales por rutas nombradas;
- corregir el enlace fijo de `folio-invalido.blade.php`;
- convertir los closures de `/`, `/externa`, `/diplomados` y `/api/user`;
- agregar las pruebas de invariantes y el escaneo de referencias;
- agregar pruebas de humo mínimas por módulo.

Ese PR no cambia ningún nombre ni URI visible. Su valor es que convierte la auditoría en una red de seguridad antes de empezar a renombrar.
