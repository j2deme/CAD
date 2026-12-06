# Auditoría visual inicial

**Fecha de revisión:** 5 de diciembre de 2026  
**Tipo:** revisión heurística visual, automatizada y estática.  
**Estado:** diagnóstico inicial completo para las pantallas y perfiles accesibles; no es una auditoría formal de conformidad ni una prueba de usabilidad moderada.

## Resumen

La plataforma conserva una identidad institucional reconocible en la cabecera, los logotipos y el azul marino. Sin embargo, esa identidad no se sostiene mediante un sistema visual compartido. Los módulos resuelven de forma distinta navegación, formularios, botones, iconografía, tablas, estados y espaciado.

El hallazgo de mayor impacto comprobado es el desbordamiento de **Inicio** en móvil. También se encontraron filtros sin etiqueta accesible asociada, tablas que requieren desplazamiento lateral, estilos repetidos entre Bootstrap/Tailwind y estilos locales, y una vista externa que declara de nuevo la estructura completa del documento dentro de un layout existente.

## Alcance y método

- Inventario de las **96 vistas Blade** y revisión de layouts, componentes y estilos.
- Navegación automatizada de **39 rutas GET** entre los perfiles de participante, instructor y jefatura.
- Revisión representativa de Inicio, documentación, cursos, usuarios, departamentos, periodos, solicitudes DNC, capacitación externa y diplomados.
- Capturas de escritorio y de viewport móvil de 390 px en Inicio y pantallas representativas de lista y formulario.
- Inspección ligera del DOM para ancho de documento, tablas y filas, campos, asociación de etiquetas, nombres de controles, imágenes sin `alt` y errores JavaScript.
- Las 39 visitas terminaron mostrando HTTP 200; no se detectaron excepciones JavaScript ni el error fatal de Laravel. **Una excepción importante:** la ruta `/Solicitudes`, probada como jefatura, redirigió a `/inicio` por la restricción del rol; la vista administrativa no se consideró inspeccionada.
- No se ejecutaron acciones de crear, editar o eliminar registros. Solo se usó el POST necesario para iniciar sesiones de demostración.

### Limitaciones

- La cuenta administrativa exclusiva no fue usada; faltó una credencial de demostración verificada.
- El volumen de datos es reducido (5 usuarios, 6 departamentos, 1 periodo, 1 curso, 1 diplomado, 2 solicitudes DNC y 3 registros de capacitación externa, entre otros), por lo que la revisión de paginación y densidad a escala es limitada.
- El chequeo de etiquetas es una inspección DOM sencilla; no sustituye pruebas con lector de pantalla ni una auditoría WCAG completa.
- No se hicieron entrevistas, pruebas moderadas ni observación de tareas con usuarios.

## Hallazgos priorizados

### A1. Inicio se desborda en móvil

**Prioridad: alta.** A 390 px de viewport, el ancho de documento alcanza **778 px** para participante, instructor y jefatura. El contenido de la aplicación queda en una columna estrecha y el pie de página/iframe produce un área lateral vacía. La evidencia apunta al pie de página, que distribuye tres columnas de ancho completo y contiene un mapa incrustado con ancho fijo.

**Archivo principal:** `resources/views/components/footer.blade.php`.

**Alcance exacto:** el mismo desbordamiento no se reprodujo en las pantallas representativas de formularios y listados. No debe generalizarse como un fallo de todas las páginas.

### A2. Búsquedas y filtros carecen de etiquetas persistentes en varias pantallas

**Prioridad: alta.** El chequeo DOM encontró campos sin asociación a `<label>`, `aria-label` o `aria-labelledby`:

| Pantalla | Campos sin etiqueta / total revisado |
|---|---:|
| `usuarios` | 4 / 4 |
| `Cursos` | 2 / 2 |
| `MisSolicitudes` | 3 / 3 |
| `externa/datos` | 3 / 3 |
| `externa/mis-capacitaciones` | 3 / 3 |
| `diplomados/solicitudes` | 4 / 4 |
| `diplomados/en-curso/docente` | 3 / 3 |
| `instructor/cursos` | 2 / 2 |
| `diplomados/en-curso/instructor` | 1 / 1 |
| `diplomados/diplomados` | 3 / 5 |

Algunos campos tienen placeholder, pero el placeholder no sustituye una etiqueta persistente y programáticamente asociada. En cambio, el formulario de solicitud DNC tuvo etiquetas asociadas en sus 8 campos revisados y el formulario de capacitación externa en sus 12 campos.

**Propuesta:** el campo compartido debe aceptar `label`, `hint`, `error`, `required`/`optional` y contenido adicional; cada vista conserva la responsabilidad de elegir el texto apropiado para su tarea.

### A3. Las tablas móviles ocultan columnas hasta que se desplazan

**Prioridad: alta en listas de trabajo frecuente.** Los contenedores de tabla evitan que la página entera supere el viewport, pero las capturas móviles de Usuarios, Cursos y capacitación externa muestran solo parte de las columnas. La persona necesita desplazar horizontalmente la tabla para conocer los datos restantes; la presencia de más contenido no siempre resulta evidente.

**Propuesta:** priorizar columnas por tarea, ofrecer una vista compacta/tarjeta o detalle en pantallas pequeñas cuando corresponda, y mostrar una señal clara si el desplazamiento horizontal se mantiene. No todo listado tiene que convertirse automáticamente en tarjetas.

### A4. No hay una fuente única de tokens y componentes

**Prioridad: alta, de raíz.** El inventario de 96 vistas encontró Bootstrap en aproximadamente 30–31 archivos, Font Awesome en aproximadamente 30–32, bloques `<style>` en unos 50 y atributos `style` en unos 30. La diferencia entre conteos depende de si se cuenta cualquier referencia o específicamente enlaces CDN; son señales exploratorias, no métricas de calidad exactas.

Los estilos de tabla se repiten en Usuarios, Departamentos, Periodos y Cursos; en la vista externa aparecen variantes adicionales. Acciones equivalentes cambian de color y medida entre pantallas. La hoja global `resources/css/app.css` contiene directivas Tailwind, pero no una capa de tokens y componentes que gobierne esos patrones.

**Propuesta:** mantener la pila existente y construir componentes Blade abiertos y componibles. No retirar Bootstrap de una vez: migrar gradualmente y comprobar cada módulo.

### A5. Formulario externo vuelve a declarar el documento HTML

**Prioridad: media-alta.** `resources/views/externa/formulario.blade.php` declara `DOCTYPE`, `html`, `head` y `body` dentro del componente `x-app-externa-layout`, que ya entrega una estructura de documento. La vista también declara CSS y estilos globales para `body`.

**Precisión:** la pantalla funcionó, no tuvo errores de JavaScript y **no presentó overflow móvil** a 390 px. El hallazgo es principalmente de estructura y mantenimiento: aumenta el riesgo de colisiones de estilos y dificulta mantener una apariencia compartida.

### A6. Navegación móvil y estado activo necesitan una regla común

**Prioridad: media-alta.** Hay layouts y navegaciones diferenciados por módulo. El estado activo de Inicio consulta `routeIs('dashboard')`, aunque la ruta de inicio observada es `inicio`; el estado puede no reflejar la ubicación. El menú móvil se mantiene aparte de la navegación de escritorio y su botón hamburguesa carece de un nombre accesible explícito en el marcado revisado.

La prueba `/Solicitudes` con jefatura terminó en Inicio; esto es coherente con la restricción de rol, pero no permitió auditar la vista administrativa.

### A7. Identidad, color, iconografía y tipografía

**Prioridad: media.** Se conserva el azul institucional `#1B396A`, pero también aparecen violetas, verdes, amarillos y azules de Bootstrap para acciones de prominencia similar. El color a veces identifica el módulo y otras veces parece expresar significado o tipo de acción.

Figtree es la fuente base observada, pero hay vistas que declaran otras familias. Font Awesome se combina con SVG dentro de las vistas. Existen botones con icono sin texto visible; se deben revisar sus nombres accesibles y su área táctil.

**Propuesta:** conservar la identidad oficial; definir una paleta semántica y acentos de módulo discretos; elegir una familia de iconos y un diccionario de significados; evaluar Google Sans frente a Figtree en tablas, formularios y textos largos. Evitar que color sea el único portador del significado.

### A8. Formularios con jerarquías y agrupaciones distintas

**Prioridad: media.** El formulario DNC presenta una cuadrícula de dos columnas que pasa a una en móvil y usa etiquetas visibles. El registro de diplomado tiene 11 campos en una secuencia larga; el formulario de curso es de una columna e incluye selección múltiple con instrucciones Ctrl/Cmd. Las páginas cargaron y no se desbordaron, pero los patrones, jerarquía, secciones y acciones varían entre módulos.

**Propuesta:** establecer encabezado/contexto, secciones temáticas, campos etiquetados, validación junto al campo y acciones al final, con variantes compactas según la tarea.

### A9. Otros puntos del inventario

- Se encontraron cerca de 50 bloques de CSS local y cerca de 39 vistas con scripts embebidos, lo que dificulta rastrear el origen de estilos e interacciones.
- Algunas listas resuelven estados vacíos explícitamente (Cursos Disponibles, Oferta de Diplomados); otros patrones deben converger hacia estados distintos para “sin registros”, “sin coincidencias” y error.
- El pie institucional da continuidad visual, pero su composición móvil requiere reestructuración.

## Aspectos positivos

- 39 visitas GET completaron sin error fatal ni excepción JavaScript.
- La marca institucional y la navegación azul son reconocibles.
- Los formularios de DNC y capacitación externa tienen etiquetas asociadas en las capturas revisadas.
- Algunos listados muestran conteo de resultados y estados vacíos útiles.
- No se encontraron imágenes sin atributo `alt` en las pantallas inspeccionadas.
- Los listados caben en el ancho global del viewport, aunque parte de sus columnas necesita desplazamiento lateral.

## Evidencia local temporal

Los artefactos de navegación se conservaron fuera del repositorio en `/tmp/opencode/cad-audit/`, junto con `results.json`. Capturas iniciales de Inicio y acceso:

- `/tmp/opencode/cad-login-desktop.png`
- `/tmp/opencode/cad-inicio-desktop.png`
- `/tmp/opencode/cad-inicio-mobile.png`

Estas capturas corresponden al entorno local con datos de demostración y no deben tomarse como un diseño ya aprobado.
