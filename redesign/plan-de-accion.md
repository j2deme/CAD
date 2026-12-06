# Plan de acción para el rediseño UI/UX

## Alcance y límites

Este plan organiza un rediseño gradual de la presentación y la experiencia. **No incluye cambiar rutas, middleware, permisos, controladores ni reglas operativas.** El usuario está trabajando en la nomenclatura de rutas; esa pista es una dependencia externa y se coordinará sin editarla desde este plan.

Las fases que incluyen código son propuestas; todavía no se implementan con este documento. Cada bloque debe validarse antes de ampliar su alcance.

## Prioridades

- **P1 — urgente:** problemas de adaptación o acceso que bloquean comprensión/uso.
- **P2 — fundacional:** inconsistencias repetidas que impiden homogeneidad y mantenimiento.
- **P3 — pulido:** refinamientos de identidad y percepción después de resolver patrones base.

## Fases

### Fase 0 — Coordinar el trabajo paralelo y proteger operación

**Prioridad:** dependencia de planificación.  
**Trabajo:**

- Acordar cómo se coordinará el trabajo de rutas que realiza el usuario.
- Registrar qué rutas/nombres quedan estables para que las vistas/componentes los consuman.
- Mantener el comportamiento de roles y permisos tal como está mientras se audita la UI.
- Conservar una línea base de rutas, resultados de filtros y accesos por rol antes de cualquier migración visual.

**Criterio de salida:** existe un mapa de tareas/pantallas por rol y un punto de coordinación de rutas. No se renombra ninguna ruta dentro del rediseño visual.

### Fase 1 — Resolver defectos visuales comprobados

**Prioridad:** P1.  
**Pantallas:** Inicio para participante, instructor y jefatura; búsqueda/filtros usados frecuentemente.

**Trabajo:**

- Reorganizar el pie de página y el mapa para que Inicio no se desborde a 390 px.
- Probar encabezado, módulos, tarjetas y pie con distintos perfiles.
- Incorporar etiquetas persistentes a búsqueda y filtros de Usuarios, Cursos, DNC, externa y diplomados.
- Nombrar accesiblemente el control de menú móvil.
- Hacer visible cuándo una tabla tiene desplazamiento lateral y priorizar columnas móviles.

**Aceptación:** document width ≤ viewport para Inicio y páginas probadas; tablas con scroll interno tienen indicación; filtros tienen nombre accesible; no cambia el resultado funcional.

### Fase 2 — Decidir fundamentos institucionales

**Prioridad:** P2.  
**Trabajo:**

- Revisar manuales/recursos de identidad, logotipos y colores existentes.
- Definir tokens preliminares de marca, superficies, texto, foco y estados.
- Comparar Figtree con Google Sans en tabla de usuarios, formulario largo y títulos de módulo.
- Comparar Font Awesome con una familia de trazo consistente (p. ej. Lucide) y acordar un diccionario de iconos.
- Definir vocabulario UX para nombres de pantallas, secciones, acciones, filtros y estados, separado de nombres técnicos de componentes/rutas.
- Crear muestras estáticas de escritorio/móvil; validar con el usuario y una o más personas usuarias antes de comprometerse con una implementación amplia.

**Aceptación:** decisiones registradas con ejemplos visibles en cabecera, Inicio, tabla y formulario; identidad institucional reconocible; contraste y foco revisados.

### Fase 3 — Construir la base de componentes Blade

**Prioridad:** P2.  
**Trabajo propuesto:**

1. Tokens y capa global de estilos.
2. Botones, iconos, campos y estados de validación.
3. Page header y navegación desktop/móvil.
4. Card, badge, alert y empty state.
5. Table, filter bar, conteo y paginación.
6. Dialog/confirmación accesible.

Las APIs finales se derivarán de un par de pantallas, no de una abstracción anticipada. Los textos como `label` y `hint` se aportan desde las vistas mediante props/slots.

**Aceptación:** cada componente tiene uso documentado, variantes limitadas, ejemplo Blade, estados responsive y verificación accesible básica. Sin React/Inertia ni eliminación global de Bootstrap.

### Fase 4 — Piloto con una tabla y un formulario

**Prioridad:** P2.  
**Piloto propuesto:**

- Tabla de Usuarios (búsqueda, filtros, conteo, acciones, columna móvil).
- Formulario Solicitar curso (campos, ayudas, errores, acción primaria y agrupación).

Son pantallas con datos y acceso disponibles para jefatura, y prueban dos patrones de alta reutilización. El formulario externo puede servir de candidato posterior una vez aislada su estructura HTML interna.

**Validaciones:** escritorio y móvil; datos vacíos y poblados; etiquetas; teclado; estados de foco/error; visibilidad por rol; rutas y operaciones sin cambiar.

**Aceptación:** el usuario aprueba la dirección y los dos flujos se leen de manera coherente. No hacer migración masiva antes de esta revisión.

### Fase 5 — Migración gradual por patrones y módulos

**Prioridad:** P2.  
**Secuencia sugerida:**

1. Layouts compartidos, navegación y footer.
2. Listados similares: Departamentos, Periodos, Cursos, Usuarios.
3. Formularios de uso frecuente.
4. Capacitación externa y Diplomados, que hoy tienen sus propios estilos y dependencias de Bootstrap.
5. Pantallas restantes, estados de vacío/error y documentos secundarios.

Por cada bloque, migrar CSS/HTML al componente, quitar únicamente dependencias que la vista ya no usa y verificar el diff. Mantener compatibilidad temporal mientras conviven vistas migradas y legadas.

### Fase 6 — Validación y cierre por módulo

**Prioridad:** transversal.  
**Pruebas por cada módulo:**

- Perfil y rol representativo; pantallas desktop y móvil (mínimo 390 px y tablet/escritorio).
- Rutas que el usuario haya dejado estables, navegación, permiso esperado y acción activa.
- Estados con y sin datos, filtros aplicados, coincidencias cero y errores de validación.
- Ancho de documento, tabla scrollable, foco visible, labels, nombres de botones y contraste.
- Consola sin errores y operaciones existentes sin regresiones.
- Actualizar este directorio con las decisiones y patrones reutilizables aprendidos.

**Administración:** repetir la revisión cuando exista una cuenta de prueba administrativa verificada; no modificar una cuenta existente para habilitarla.

## Riesgos y mitigaciones

| Riesgo | Mitigación |
|---|---|
| Rediseñar mientras cambian rutas | Mantener las rutas fuera de alcance; coordinar y consumir nombres ya acordados. |
| Bootstrap y Tailwind chocan durante la transición | Migrar vista por vista y retirar solo imports ya innecesarios. |
| Abstraer componentes antes de conocer tareas | Probar primero la tabla y el formulario piloto; mantener slots para contenido de dominio. |
| Copiar estética de shadcn sin identidad | Partir de identidad institucional, validar muestras propias y usar shadcn como referencia de composición. |
| Mejorar la apariencia pero empeorar claridad operativa | Validar etiquetas y nombres con perfiles usuarios; preservar reglas de negocio y rutas. |
| Evaluar responsive con pocos datos | Probar estados con pocos y muchos registros cuando haya dataset de prueba autorizado. |

## Decisiones aún pendientes

- Colores institucionales secundarios y paleta semántica final.
- Google Sans frente a Figtree y modalidad de distribución tipográfica.
- Familia de iconos.
- Diseño móvil de tablas: cards, columnas prioritarias o scroll con indicación según pantalla.
- Terminología UX y nomenclatura de secciones por rol.
- Cuenta/entorno administrativo de prueba para completar cobertura de roles.
