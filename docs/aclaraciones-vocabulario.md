# Aclaraciones de vocabulario y dominio de datos

**Corte:** 2026-12-18. **Estado:** decisiones semánticas aprobadas por el usuario; implementación progresiva. Los acuerdos descriptivos son vigentes. Los dominios con validaciones nuevas se implementan por lotes y se documentan al aplicarse; no se renombra físicamente una columna sin migración reversible.

**Para qué sirve:** registrar el significado de etiquetas genéricas (`tipo`, `clase`, `estatus`, `estado`) y de los identificadores de capacitación. La gestión por estatus de solicitudes y la verificación de correo ya están implementadas. En este lote también se implementa el detalle obligatorio de `origen = Otro` y se hace más representativa la información ficticia de desarrollo/pruebas.

## 0. Propuesta en bloque para aprobación

El usuario aprobó este bloque el 2026-12-18 con las precisiones de DNC, folio/número de registro y detalle obligatorio de «Otro» que se detallan abajo. Los significados son oficiales; las validaciones restantes se incorporan gradualmente, sin renombres físicos destructivos.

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

1. **DNC:** nombre institucional: “Detección de Necesidades de Capacitación (DNC)”. Es el instrumento para reunir necesidades; la jefatura de departamento es quien registra cada solicitud. La interfaz puede usar “solicitud DNC” para la fila individual. Cuando coordinación registra un curso derivado, la solicitud queda aceptada/atendida.
2. **Folio vs. número de registro:** son conceptos distintos. Todo curso interno requiere número de registro. La capacitación externa (incluido un curso o diplomado externo) puede tener folio; se conserva en `capacitaciones_externas.folio`. Las pantallas externas deben decir “Folio”, no “Número de registro”. Los registros internos conservan `numero_registro`.
3. **`tipo` y `clase`:** `cursos.tipo` (`Curso`, `Taller`, `Curso/Taller`) describe el formato; `cursos.clase` (`Docente`, `Profesional`) el público objetivo. `diplomados.tipo` (`Interno`, `Externo`) describe el alcance; `diplomados.clase` (`Docente`, `Profesionalizante`) la orientación/categoría. Se conservan los nombres físicos actuales.
4. **Prioridad y origen:** `solicitudes_curso.prioridad` usa catálogo `Alta`, `Media`, `Baja`, definido por la jefatura. `origen` usa el catálogo (`Evaluación Docente`, `Evaluación Departamental`, `Programas de estudio`, `Concentrado de capacitación`, `Necesidades institucionales`, `Otro`). Si se elige “Otro”, el detalle libre es obligatorio y se guarda en `solicitudes_curso.origen_otro`; la migración es aditiva y reversible.
5. **`users.tipo` frente a roles:** `tipo` describe la relación laboral; un Docente puede o no tener rol Instructor. El alta captura ambos de forma independiente.
6. **`historial_usuarios`:** se conserva como traza de cambios de tipo/estatus. Los reportes del estado actual usan `users`.

### 0.4 Aprobación registrada

Aprobado por el usuario el 2026-12-18: el bloque semántico es aceptado con las precisiones anteriores. Ya se implementaron el detalle obligatorio para origen DNC “Otro”, las etiquetas DNC y de folio/número de registro, validaciones de tipo/clase y varias transiciones DNC, diplomados, capacitación externa y calificaciones. El Excel `Listado Capacitación Docente por Academia.xlsx` es referencia local: no se copia ni modifica, no se agrega a Git, y solo inspira títulos de datos ficticios sin información personal.

**Cómo usarlo:**

1. Cada ficha indica dónde vive el dato, los valores observados en el código y las preguntas concretas.
2. El **propietario funcional** sugerido responde; no se requiere conocimiento técnico, solo la regla de negocio.
3. La decisión se anota en la columna final. Si implica un cambio físico de nombre o de valores, se agenda como lote aparte.
4. Mientras no haya decisión, el sistema sigue funcionando como hoy; este documento no cambia comportamiento.

---

## 1. Matriz de estados y valores

Los siguientes dominios y significados quedaron aprobados. Los valores numéricos se conservan; las validaciones de entrada y transiciones se incorporan por lotes sin cambiar datos históricos en silencio.

| Dato | Regla semántica aprobada |
|---|---|
| `users.tipo` | `1 = Docente`, `2 = Administrativo`, `3 = Otro`; independiente de roles. |
| `users.estatus` | `1 = activa`, `0 = inactiva`; conservar historial al desactivar. |
| `cursos.estatus` | `1 = activo/en curso`, `0 = terminado`; puede reabrirse explícitamente. |
| `cursos.estado_calificacion` | `0 = sin calificar/devuelta`, `1 = cargadas por instructor`, `2 = entregadas a participantes`; devolución `1 → 0`. |
| `solicitudes_curso.estatus` | `0 = Pendiente`, `1 = Negada`, `2 = Aceptada/atendida al asociar un curso`; los estados aceptados y negados no se vuelven a abrir. |
| `diplomado_participante.estatus` | `0 = pendiente`, `1 = negada`, `2 = aprobada`; decisión final. |
| `diplomado_instructor.estatus` | Misma escala; aprobada habilita el reconocimiento/constancia. |
| `capacitaciones_externas.estado` | `pendiente`, `validado`, `rechazado`; validar requiere folio y rechazo no genera constancia. |
| `curso_participante.acreditado` | `0 = sin calificar`, `1 = calificado menor a 70`, `2 = calificado con 70 o más`. |
| `encuestas.participacion` | `1 = participó/respondió`, `0 = no participó`; no representa asistencia. |
| `historial_usuarios` | Fotografía histórica de tipo/estatus y su vigencia; el estado actual se consulta en `users`. |
| `departamentos.user_id` | Jefatura vigente única del departamento. |

---

## 2. Reglas operativas aprobadas

- **DNC:** es el instrumento de Detección de Necesidades de Capacitación. La jefatura crea la solicitud individual; coordinación la atiende al registrar el curso correspondiente. Una solicitud se vincula como máximo a un curso y cada curso a una sola solicitud; los registros históricos sin vínculo comprobado permanecen sin asignar y no se infieren por nombre.
- **Identificadores:** el curso interno requiere número de registro. La capacitación externa individual (curso o diplomado) puede recibir folio en su flujo de revisión.
- **Diplomados externos:** el módulo Diplomados también conserva el tipo `Externo`: administración registra ofertas de otras instituciones para control y estadísticas institucionales. Es distinto del expediente individual de Capacitación externa; actualmente no existe una vinculación automática entre ambos registros.
- **Catálogos de curso/diplomado:** los valores de `tipo` y `clase` se interpretan según la entidad, como consta en la sección 0.3. Se mantienen los nombres de columna existentes.
- **Estados:** los dominios y las transiciones oficiales están en la matriz de la sección 1. Las validaciones en controladores se incorporan de forma progresiva; no se reescriben estados históricos automáticamente.
- **Origen DNC:** los valores permitidos son los del catálogo de la sección 0.3. “Otro” requiere texto adicional en `origen_otro`; el detalle se conserva junto a la solicitud.
- **Jefatura y cuenta:** `departamentos.user_id` identifica la jefatura vigente; `users.tipo` describe tipo de usuario y `user_roles` permisos. `historial_usuarios` se conserva como trazabilidad.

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

### 4.3 Seeders (acuerdos implementados)

- La instalación base crea idempotentemente la cuenta administrativa y su perfil, sin datos de demo o pruebas.
- `DemoSeeder` prepara una muestra integral para revisión humana solo en `local`; `PruebasSeeder` instala un escenario determinista solo en `testing`.
- Ambos escenarios comparten fixture operativa sintética, pero usan cuentas separadas. El Excel de referencia no se versiona ni se importa y no aporta datos personales a las muestras.

---

## 5. Implementación progresiva

1. Aplicar primero el catálogo y detalle de origen DNC, y actualizar el vocabulario de identificadores en formularios y documentos.
2. Mantener el Excel de referencia fuera de Git; los seeders usan únicamente escenarios ficticios y títulos de capacitación sin información personal.
3. Continuar con validaciones de catálogos y transiciones de estado por proceso, cada una acompañada de BDD, pruebas HTTP y actualización del diccionario.
4. Cualquier cambio físico futuro requiere migración reversible; no se migran datos históricos por inferencia.
