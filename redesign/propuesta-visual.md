# Propuesta de dirección visual

## Intención

Una plataforma **institucional contemporánea, clara y ejecutiva**, con identidad reconocible y color suficiente para dar orientación sin convertir cada módulo o acción en una paleta independiente.

La referencia a shadcn/ui es principalmente de método: componentes abiertos, componibles, coherentes y personalizables. La implementación seguirá en Blade.

## Composición

- Mantener logotipos y elementos oficiales con presencia ordenada; evitar repetir banners pesados cuando no aporten contexto.
- Usar fondos neutros claros, separación y espacio consistentes, bordes ligeros y elevación moderada.
- Dar a cada página un encabezado con título comprensible, breve contexto cuando aporte valor y acciones agrupadas según prioridad.
- Priorizar una acción principal por tarea; las secundarias deben ser discretas y las destructivas claramente diferenciadas.
- Aplicar un patrón predecible a tablas y formularios, conservando variaciones justificadas por contenido.

## Color

- Azul institucional como color de marca y navegación.
- Neutros para superficies, lectura y estructura.
- Colores semánticos para éxito, advertencia, error, información y estado neutro.
- Acentos de módulo limitados a señales de contexto (por ejemplo, badge o detalle), no a botones primarios alternantes.
- Contraste, texto y forma/icono deben reforzarse mutuamente; no expresar estado solo con color.

Los valores finales deben contrastarse con el manual institucional y probarse en UI real; todavía no se aprueba una paleta definitiva.

## Tipografía e iconos

- Evaluar Figtree y Google Sans con textos de la plataforma, especialmente nombres completos, títulos largos, formularios y tablas.
- Evitar declarar familias tipográficas distintas dentro de vistas sueltas.
- Seleccionar una sola familia de iconos y ofrecerla mediante componentes Blade. Validar consistencia de trazo, escala y comprensión.
- Estandarizar los significados de Ver, Editar, Eliminar, Crear, Buscar, Descargar y estados.

## Componentes y UX copy

Los componentes determinan estructura, interacción, variantes y accesibilidad; las vistas deciden el texto propio de la operación. Por ejemplo, un campo puede recibir `label`, `hint`, `error` y slot del control sin decidir si debe llamarse “Departamento”, “Área” o de otra forma.

La nomenclatura de secciones y acciones necesita un glosario UX revisado por rol. La misma acción debe usar la misma expresión en navegación, botón, encabezado y confirmación siempre que el contexto sea equivalente.

## Referencias visuales

La cabecera oficial y el azul `#1B396A` observados son el punto de partida. Capturas diagnósticas de ejemplo están fuera del repositorio en:

- `/tmp/opencode/cad-inicio-desktop.png`
- `/tmp/opencode/cad-inicio-mobile.png`
- `/tmp/opencode/cad-audit/jefatura-usuarios-mobile.png`
- `/tmp/opencode/cad-audit/jefatura-cursos-mobile.png`
- `/tmp/opencode/cad-audit/jefatura-externa-datos-mobile.png`
- `/tmp/opencode/cad-audit/jefatura-solicitarcursos-mobile.png`

Son evidencia del estado actual, no mockups ni aprobación de diseño.
