# Aclaraciones de vocabulario y dominio de datos

**Corte:** 2026-12-18. **Estado:** propuesta en bloque pendiente de aprobación; no se ha implementado ningún cambio de esquema o validación derivado de este documento.

**Para qué sirve:** la base de datos ya usa nombres más consistentes, pero varias columnas conservan etiquetas genéricas (`tipo`, `clase`, `estatus`, `estado`) cuyos valores significan cosas distintas según la tabla. Este documento reúne las preguntas necesarias para confirmar el significado y el dominio de cada dato. Las reglas ya implementadas de archivo lógico de solicitudes y verificación de correo no forman parte de esta propuesta: ya están aprobadas y aplicadas.

## 0. Propuesta en bloque para aprobación

Se propone aprobar o corregir el siguiente bloque completo. La aprobación autoriza a documentar estos significados como reglas oficiales; cualquier renombre físico, validación nueva o cambio de valores se agenda en un lote posterior con migración reversible.

### 0.1 Decisión transversal

- `estado` nombra la situación de un proceso o flujo (curso, calificación, capacitación externa); `estatus` nombra la situación de una persona o solicitud (`users`, `solicitudes_curso`, `diplomado_participante` y `diplomado_instructor`). Se conservan los nombres físicos actuales para no mezclar semántica con renombres.
- Los códigos numéricos `0/1/2` se consideran catálogos oficiales documentados; no se migran a texto en el corto plazo.
- `users.tipo` clasifica el perfil laboral y `user_roles` asigna permisos; son dimensiones independientes.

### 0.2 Matriz de estados propuesta

| Dato | Propuesta |
|---|---|
| `users.tipo` | `1 = Docente`, `2 = Administrativo`, `3 = Otro`; catálogo cerrado y validado; independiente de los roles; no se deriva un rol del tipo ni viceversa. |
| `users.estatus` | `1 = activa`, `0 = inactiva`; desactivar conserva datos e historial; la baja de cuenta es un flujo separado. |
| `cursos.estatus` | `1 = activo / en curso`, `0 = terminado`; administración o CAD puede iniciar o terminar; un terminado puede reabrirse explícitamente con iniciar; las fechas no cambian el estado automáticamente. |
| `cursos.estado_calificacion` | `0 = sin calificar o devueltas al instructor`, `1 = calificaciones cargadas por el instructor`, `2 = calificaciones entregadas a participantes`; la secuencia normal es `0 → 1 → 2` y coordinación puede devolver `1 → 0`; `2` no significa “sin calificar”. |
| `solicitudes_curso.estatus` | `0 = Pendiente`, `1 = Negada`, `2 = Aceptada / curso asociado`; una pendiente solo pasa a negada o aceptada; una aceptada no se revierte ni se elimina o archiva; una negada puede archivarse lógicamente y no se reabre. |
| `diplomado_participante.estatus` | `0 = pendiente`, `1 = negada`, `2 = aprobada`; la decisión es final y una negada no vuelve a pendiente. |
| `diplomado_instructor.estatus` | Misma escala `0/1/2` que participante; aprobada habilita el reconocimiento o constancia de instructor; negada no vuelve a pendiente. |
| `capacitaciones_externas.estado` | `pendiente`, `validado`, `rechazado`; pendiente es el estado inicial; validado requiere folio; rechazado no genera constancia y no vuelve a pendiente; no se agrega “en revisión” por ahora. |
| `curso_participante.acreditado` | `0 = sin calificar`, `1 = calificado y no acreditado` (menor a 70), `2 = calificado y acreditado` (70 o más); 70 es la calificación mínima institucional fija para constancias y verificación. |
| `encuestas.participacion` | `1 = participó / responde la encuesta`, `0 = no participó`; se usa para contar participación, no para asistencia ni otra métrica. |
| `historial_usuarios` | Cada fila es una fotografía histórica de `users.tipo` y `users.estatus` con vigencia `fecha_inicio` / `fecha_fin`; los reportes de estado vigente leen `users` y el historial solo se usa para trazabilidad. |
| `departamentos.user_id` | Representa a la persona jefatura vigente del departamento; un departamento tiene una sola jefatura y el nombre físico se conserva en esta fase. |

### 0.3 Nombres y catálogos propuestos

1. **DNC:** nombre oficial para interfaz y reportes: “Necesidad de capacitación (DNC)” en primera mención y “Solicitud de curso” para el registro; “DNC” se conserva como sigla conocida. Una DNC aceptada se vincula a un curso cuando se marca atendida; aceptar no genera el curso por sí solo.
2. **Folio vs. número de registro:** “folio” queda reservado para `capacitaciones_externas.folio`; “número de registro” para cursos, participantes e instructores. El formato y momento de asignación se mantienen como hoy y no se reutiliza entre años.
3. **`tipo` y `clase`:** `cursos.tipo` (`Curso`, `Taller`, `Curso/Taller`) describe el formato del evento; `cursos.clase` (`Docente`, `Profesional`) el público objetivo. `diplomados.tipo` (`Interno`, `Externo`) describe el origen o alcance; `diplomados.clase` (`Docente`, `Profesionalizante`) la orientación o categoría. Se conservan los nombres físicos actuales; renombrarlos (por ejemplo a `publico_objetivo`) queda para un lote posterior.
4. **Prioridad y origen:** `solicitudes_curso.prioridad` usa catálogo cerrado `Alta`, `Media`, `Baja`, definido por la jefatura solicitante al capturar. `origen` usa el catálogo cerrado actual (`Evaluación Docente`, `Evaluación Departamental`, `Programas de estudio`, `Concentrado de capacitación`, `Necesidades institucionales`, `Otro`); “Otro” no requiere texto adicional en el corto plazo.
5. **`users.tipo` frente a roles:** `tipo` describe la relación laboral; un Docente puede o no tener rol Instructor. El alta captura ambos de forma independiente.
6. **`historial_usuarios`:** se conserva; no se simplifica antes del despliegue.

### 0.4 Aprobación solicitada

Aprobar el bloque anterior en una sola respuesta. Las preguntas y fichas de las secciones 1 y 2 quedan subordinadas a esta propuesta; si no se aprueba algún punto, se ajusta solo ese punto antes de agendar cambios.

**Cómo usarlo:**

1. Cada ficha indica dónde vive el dato, los valores observados en el código y las preguntas concretas.
2. El **propietario funcional** sugerido responde; no se requiere conocimiento técnico, solo la regla de negocio.
3. La decisión se anota en la columna final. Si implica un cambio físico de nombre o de valores, se agenda como lote aparte.
4. Mientras no haya decisión, el sistema sigue funcionando como hoy; este documento no cambia comportamiento.

---

## 1. Matriz de estados y valores

Varias columnas llamadas `estatus` o `estado` tienen dominios distintos. Esta matriz concentra las preguntas.

| Tabla.columna | Valores observados en el código | Interpretación actual | Pregunta para el área | Decisión |
|---|---|---|---|---|
| `users.tipo` | `1`, `2`, `3` | `1 = Docente`, `2 = Administrativo`, `3 = Otro` (formulario de registro) | ¿Estos tres valores siguen vigentes? ¿Qué diferencia hay entre `tipo` y el rol (`admin`, `CAD`, `Jefe departamento`, `Instructor`, etc.)? ¿Una persona puede ser “Docente” y además tener rol “Instructor”? | Propuesta 0.2, pendiente de aprobación |
| `users.estatus` | `1/0` (booleano) | Cuenta activa / inactiva | Confirmar que `0` significa cuenta deshabilitada y que no se borra historial al desactivar. | Propuesta 0.2, pendiente de aprobación |
| `cursos.estatus` | `1`, `0` | `1 = en curso`, `0 = terminado` (`iniciar_curso` pone 1; `terminar_curso` pone 0) | ¿Se conserva “en curso / terminado” o el negocio lo entiende como “activo / inactivo”? ¿Un curso terminado puede reactivarse? | Propuesta 0.2, pendiente de aprobación |
| `cursos.estado_calificacion` | `0`, `1`, `2` | `1` al subir calificaciones, `2` al entregarlas, `0` al devolverlas | ¿La secuencia correcta es “sin calificar → calificaciones subidas → calificaciones entregadas”? ¿`0` también representa “devuelto” o solo “sin iniciar”? | Propuesta 0.2, pendiente de aprobación |
| `solicitudes_curso.estatus` (antes DNC) | `0`, `1`, `2` | `0 = Pendiente`, `1 = Negado`, `2 = Aceptado` (filtros de la vista administrativa) | ¿Se mantiene esa escala? ¿“Aceptado” equivale a “convertido en curso”? | Propuesta 0.2, pendiente de aprobación |
| `diplomado_participante.estatus` | `0`, `1`, `2` | `0 = pendiente`, `1 = negada`, `2 = aprobada` | Confirmar la escala y si una solicitud negada puede volver a pendiente. | Propuesta 0.2, pendiente de aprobación |
| `diplomado_instructor.estatus` | `0`, `1`, `2` | Igual que participante | ¿Se usa la misma escala para instructor? ¿“Aprobada” habilita la constancia de instructor? | Propuesta 0.2, pendiente de aprobación |
| `capacitaciones_externas.estado` | `pendiente`, `validado`, `rechazado` | Estado de revisión del registro externo | ¿Se agrega algún estado más (por ejemplo “en revisión”)? ¿Quién puede pasar de `rechazado` a `pendiente`? | Propuesta 0.2, pendiente de aprobación |
| `curso_participante.acreditado` | `0`, `1`, `2` | `0` sin calificar; `1` calificación menor a 70; `2` calificación de 70 o más | ¿`1` significa “no acreditado” definitivo o “en proceso”? ¿La calificación mínima de 70 es regla institucional fija? | Propuesta 0.2, pendiente de aprobación |
| `encuestas.participacion` | `0`, `1` (booleano) | Se captura con dos opciones en el formulario; se usa para contar respuestas | ¿Qué representa exactamente: “asistió”, “participó” o “respondió la encuesta”? | Propuesta 0.2, pendiente de aprobación |
| `historial_usuarios.tipo` / `estatus` | copia de `users.tipo` y `users.estatus` | Fotografía histórica al cambiar tipo o estatus | Confirmar que es un histórico y que no debe usarse como estado vigente en reportes. | Propuesta 0.2, pendiente de aprobación |

**Pregunta transversal:** ¿el negocio distingue entre **estado** (situación de un proceso) y **estatus** (situación de una persona o solicitud)? Hoy ambos términos se usan de forma intercambiable en la interfaz.

---

## 2. Fichas por término

### 2.1 DNC / Solicitud de curso / Necesidad de capacitación

- **Dónde:** tabla `solicitudes_curso` (antes `dncs`), menús y documentación; el formulario habla de “necesidad de capacitación”.
- **Situación:** el nombre técnico ya se normalizó, pero la interfaz y los reportes siguen usando “DNC”. Hay tres etiquetas para el mismo flujo.
- **Preguntas:**
  1. ¿Cuál es el nombre oficial para la interfaz y los reportes: “DNC”, “Solicitud de curso” o “Necesidad de capacitación”?
  2. ¿“DNC” es una sigla que el personal reconoce y quiere conservar, o se prefiere eliminarla por ambigua?
  3. ¿Una DNC aceptada se convierte en curso, o puede aceptarse sin generar curso?
- **Propietario sugerido:** Jefaturas de Departamento y Coordinación CAD.
- **Decisión:** Propuesta en bloque en las secciones 0.2 o 0.3; pendiente de aprobación.

### 2.2 Folio vs. número de registro

- **Dónde:**
  - `cursos.numero_registro`
  - `curso_participante.numero_registro`
  - `curso_instructor.numero_registro`
  - `diplomado_participante.numero_registro`
  - `diplomado_instructor.numero_registro`
  - `capacitaciones_externas.folio`
- **Situación:** conviven dos etiquetas (“folio” y “número de registro”) para identificadores que podrían ser el mismo concepto o conceptos distintos. Los formatos observados son `TNM-169-...`, `XX-YYYY/I-XX` para instructor y `XX-YYYY/XXX` para participante.
- **Preguntas:**
  1. ¿“Folio” y “número de registro” son sinónimos o refieren a documentos distintos?
  2. ¿Qué formato oficial tiene cada uno y en qué momento se asigna: al crear el curso, al acreditarlo o al emitir la constancia?
  3. ¿El número se reutiliza entre años? ¿Se reinicia por periodo?
  4. ¿Un curso, un participante y un instructor llevan el mismo tipo de identificador o cada uno tiene su propio consecutivo?
- **Propietario sugerido:** Coordinación CAD / Control Escolar.
- **Decisión:** Propuesta en bloque en las secciones 0.2 o 0.3; pendiente de aprobación.

### 2.3 `tipo` y `clase` en cursos y diplomados

- **Dónde:** `cursos.tipo`, `cursos.clase`, `diplomados.tipo`, `diplomados.clase`.
- **Valores observados:**
  - `cursos.tipo`: `Curso`, `Taller`, `Curso/Taller`.
  - `cursos.clase`: `Docente`, `Profesional`.
  - `diplomados.tipo`: `Interno`, `Externo`.
  - `diplomados.clase`: `Docente`, `Profesionalizante`.
- **Situación:** la misma pareja de etiquetas (`tipo`/`clase`) describe dimensiones distintas en cada entidad. Además, “clase” suena a categoría, pero en cursos parece indicar el público objetivo.
- **Preguntas:**
  1. ¿Qué dimensión representa `tipo` en cada caso: formato del evento, origen o público?
  2. ¿Qué dimensión representa `clase`: público objetivo, categoría académica o tipo de reconocimiento?
  3. ¿Los catálogos deben ser cerrados y validados, o se permite capturar valores nuevos?
  4. ¿Conviene renombrar `clase` a algo más explícito (`publico_objetivo`, `categoria`) en una fase posterior?
- **Propietario sugerido:** Coordinación de Cursos y Coordinación de Diplomados.
- **Decisión:** Propuesta en bloque en las secciones 0.2 o 0.3; pendiente de aprobación.

### 2.4 `estatus`, `estado` y `estado_calificacion`

- **Dónde:** ver matriz de la sección 1.
- **Preguntas:**
  1. ¿Se adopta una convención única: `estado` para procesos y `estatus` para personas/solicitudes?
  2. ¿Los valores numéricos `0/1/2` se documentan como códigos oficiales o se migran a texto legible?
  3. ¿Se requieren reglas de transición (por ejemplo, de “pendiente” solo a “aprobada” o “negada”)?
- **Propietario sugerido:** Coordinación CAD con cada área dueña del proceso.
- **Decisión:** Propuesta en bloque en las secciones 0.2 o 0.3; pendiente de aprobación.

### 2.5 `prioridad` y `origen` en solicitudes de curso

- **Dónde:** `solicitudes_curso.prioridad`, `solicitudes_curso.origen`.
- **Valores observados:**
  - `prioridad`: `Alta`, `Media`, `Baja`.
  - `origen`: `Evaluación Docente`, `Evaluación Departamental`, `Programas de estudio`, `Concentrado de capacitación`, `Necesidades institucionales`, `Otro`.
- **Preguntas:**
  1. ¿El catálogo de prioridad es fijo o puede cambiar por periodo?
  2. ¿“Otro” requiere texto libre adicional? Hoy `origen` es texto y no guarda detalle del “Otro”.
  3. ¿La prioridad la define la jefatura, la CAD o se calcula?
- **Propietario sugerido:** Jefaturas de Departamento / CAD.
- **Decisión:** Propuesta en bloque en las secciones 0.2 o 0.3; pendiente de aprobación.

### 2.6 `departamentos.user_id` (jefatura)

- **Dónde:** `departamentos.user_id`.
- **Situación:** por el uso se sabe que representa a la persona que es jefatura del departamento, pero el nombre de la columna no lo expresa.
- **Preguntas:**
  1. ¿`user_id` representa siempre a la jefatura vigente, o puede representar a otra persona responsable?
  2. ¿Un departamento puede tener más de una jefatura o suplente?
  3. ¿Se renombra a `jefe_user_id` en una fase posterior o se documenta el significado y se conserva el nombre?
- **Propietario sugerido:** Dirección Académica / Recursos Humanos.
- **Decisión:** Propuesta en bloque en las secciones 0.2 o 0.3; pendiente de aprobación.

### 2.7 `users.tipo` frente a roles

- **Dónde:** `users.tipo` y `user_roles`.
- **Situación:** `tipo` clasifica a la persona (`Docente`, `Administrativo`, `Otro`) y `user_roles` asigna permisos (`admin`, `CAD`, `Jefe departamento`, `Instructor`, etc.). Son conceptos distintos, pero se usan juntos y pueden confundirse.
- **Preguntas:**
  1. ¿`tipo` describe la relación laboral y `rol` los permisos? ¿Se documenta así?
  2. ¿Una persona con `tipo = Docente` puede no tener rol `Docente`? ¿Y al revés?
  3. ¿El alta de usuarios debe pedir ambos datos o el rol se deriva del tipo?
- **Propietario sugerido:** Administración de Personal / CAD.
- **Decisión:** Propuesta en bloque en las secciones 0.2 o 0.3; pendiente de aprobación.

### 2.8 `historial_usuarios`

- **Dónde:** `historial_usuarios.tipo`, `historial_usuarios.estatus`, `fecha_inicio`, `fecha_fin`.
- **Preguntas:**
  1. ¿Se confirma que cada fila es una fotografía del estado de la cuenta y no un estado operativo?
  2. ¿Se necesita conservar este historial para auditoría o puede simplificarse?
  3. ¿Los reportes deben leer el estado vigente de `users` y no el historial?
- **Propietario sugerido:** Administración / Auditoría interna.
- **Decisión:** Propuesta en bloque en las secciones 0.2 o 0.3; pendiente de aprobación.

---

## 3. Términos ya resueltos (no requieren nueva decisión)

Para evitar reabrir acuerdos:

- `estado` y `comentario_revision` en capacitación externa son conceptos distintos: el primero es el estado de revisión; el segundo, la observación.
- `capacitaciones_externas.user_id` es el vínculo con la cuenta; `correo` se conserva como dato histórico y respaldo para registros antiguos.
- El nombre canónico de la persona vive en `datos_generales`; `users.nombre` se retiró.
- Las tablas de relación y las solicitudes de diplomado ya usan la convención acordada; no se propone otro renombre en este documento.

---

## 4. Notas de la sesión del 2026-12-09

Decisiones de contexto aportadas por el usuario; se registran para los siguientes lotes:

### 4.1 Estado real del sistema

- La plataforma **nunca estuvo en producción**; solo se probó en ambiente local.
- No hay enlaces publicados ni QR emitidos que apunten a rutas que puedan perderse.
- Por lo tanto, el retiro de aliases puede hacerse **sin ventana de observación ni telemetría**, antes del primer despliegue. Los guardarraíles de pruebas siguen siendo útiles para evitar que se reintroduzcan nombres o URIs antiguas.
- Las URLs públicas de verificación de documentos se conservan congeladas por diseño, independientemente de los aliases.

### 4.2 Pruebas heredadas

- La verificación y restauración de cuentas por correo se implementó el 2026-12-18: se rehabilitaron la verificación de correo y la recuperación de contraseña por enlace; el registro público **sigue deshabilitado** y las altas son solo por administración o CAD.
- `ProfileTest`, las pruebas Breeze y `UserFactory` se actualizaron conforme a la aplicación real (`nombre` en `datos_generales`, `email_verified_at` en `users`), sin habilitar el registro público.

### 4.3 Seeders

- Prioridad: que una instalación desde cero cree correctamente la cuenta de administrador y sus datos generales.
- Corregir los seeders que aún escriben columnas retiradas.
- Eliminar los seeders redundantes o sin uso.
- Añadir un seeder **exclusivo para pruebas**, separado de los datos de demostración.

---

## 5. Siguiente paso

1. El usuario aprueba o ajusta la propuesta en bloque de la sección 0.
2. Las decisiones aprobadas se documentan como vigentes en `docs/diccionario-datos.md` y `docs/plan-estandarizacion-base-datos.md`.
3. Los cambios físicos o validaciones derivados se agrupan en un lote posterior con migración reversible; mientras tanto, el sistema sigue funcionando como hoy.
