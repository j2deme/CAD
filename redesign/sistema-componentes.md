# Propuesta: sistema de componentes institucional para Blade

## Objetivo

Construir una UI y UX coherentes, mantenibles y propias de la institución, inspirándose en la composición, personalización y apertura de shadcn/ui **sin migrar a React**.

La guía oficial de shadcn/ui para Laravel parte de React e Inertia. Eso no impide adoptar sus principios en este proyecto: los componentes de la aplicación pueden escribirse como componentes Blade, con Tailwind y Alpine donde se necesite interacción.

## Principios

1. **Institucional, no clon:** conservar marca y elementos oficiales; no copiar la paleta, los defaults ni la composición exacta de shadcn.
2. **Una fuente de verdad:** tokens y variantes declarados una vez; las vistas consumen componentes en vez de repetir CSS.
3. **Composición:** los componentes resuelven estructura, apariencia, estados y accesibilidad; las vistas aportan el contenido y lenguaje de su dominio.
4. **Progresivo:** Blade sigue siendo la capa de vistas. React no es requisito para estandarizar la experiencia.
5. **Semántica antes que decoración:** color, icono, texto, estado y jerarquía deben comunicar lo mismo en módulos diferentes.
6. **Responsive real:** documentar el comportamiento en móvil para navegación, tablas, filtros, formularios, diálogos y pies de página.
7. **Accesibilidad por defecto:** etiquetas persistentes, foco visible, teclado, nombres accesibles para iconos, contraste y preferencias de movimiento.
8. **No acoplar diseño a rutas:** links y acciones reciben `href`/contenido desde las vistas. Las decisiones de nombre y URL de rutas pertenecen al trabajo paralelo de nomenclatura.

## Fundamentos visuales por decidir

### Color

- Mantener el azul institucional existente como ancla y verificarlo contra los lineamientos gráficos oficiales.
- Definir superficies y texto con una escala neutral; evitar que toda tarjeta o acción compita por saturación.
- Definir colores semánticos (éxito, advertencia, error, información, neutro) y comprobar texto, iconos, badges y estados de foco.
- Usar acentos de módulo con moderación y sin confundirlos con el significado de los estados.
- No aprobar la paleta final hasta verla en la cabecera institucional, inicio, tabla densa, formulario y móvil.

### Tipografía

- Comparar Figtree con Google Sans en nombres largos, etiquetas, textos auxiliares y tablas.
- Definir una sola pila tipográfica para la aplicación y pesos limitados y documentados.
- Si se elige Google Sans, validar el archivo y la licencia de la variante seleccionada, la distribución local/remota, el rendimiento y el fallback antes de incorporarla.

### Iconografía

- Seleccionar una sola familia después de comparar la existente con una opción de trazo uniforme, por ejemplo Lucide.
- Encapsular los iconos en componentes Blade para evitar SVG duplicados e imports de fuentes por vista.
- Mantener un catálogo: ver, editar, eliminar, crear, buscar, descargar, calendario, estado, usuario, curso y departamento.
- Un icono sin texto visible debe exponer un nombre accesible. Iconos decorativos se ocultan a lectores de pantalla.
- Definir tamaño, grosor de trazo, alineación y espacio respecto a la etiqueta.

## Arquitectura sugerida

### Tokens

Centralizar variables semánticas para:

- colores de marca, superficie, texto, borde, foco y estados;
- familias, tamaños, pesos y alturas de línea tipográfica;
- escala de espaciado, radios, elevación y capas;
- tamaños y breakpoints responsive;
- movimiento y respeto a `prefers-reduced-motion`.

Los nombres expresan intención (`brand`, `surface`, `text-muted`, `danger`, `focus`) y no valores locales o nombres de una página (`purple-button`, `departments-table`). Los valores se afinarán con la identidad visual aprobada.

### Componentes Blade candidatos

| Componente | Responsabilidad / composición prevista |
|---|---|
| `ui.button` | Variantes primaria, secundaria, discreta, destructiva y enlace; tamaños, icono, loading/disabled y foco. |
| `ui.icon` | Familia seleccionada, tamaño y nombre accesible/decorativo. |
| `ui.field` | `label`, `hint`, `error`, obligatorio/opcional y slot para input/select/textarea. No fija nombres del dominio. |
| `ui.input`, `ui.select`, `ui.textarea`, `ui.checkbox` | Controles base consistentes, estados de validación, disabled y foco. |
| `ui.page-header` | Título, descripción opcional, breadcrumb/contexto y slot de acciones. |
| `ui.card` / `ui.module-card` | Superficie, jerarquía, estado y acción; acentos opcionales del módulo. |
| `ui.badge` | Estado textual y semántico, no color aislado. |
| `ui.alert` / `ui.toast` | Éxito, error, advertencia e información con duración/lectura accesibles. |
| `ui.table` / `ui.table-*` | Encabezados, filas, acciones, conteos, paginación, estados vacíos y contrato responsive. |
| `ui.filter-bar` | Búsqueda y filtros etiquetados, aplicado/limpiar y estado de resultados. |
| `ui.empty-state` | Sin registros, sin coincidencias y acción sugerida cuando corresponda. |
| `ui.dialog` | Confirmaciones y contenido modal, foco, teclado y cierre accesibles. |
| `ui.navigation-*` | Navegación desktop/móvil coherente, estado actual y slots de grupos/items visibles según las reglas existentes. |

Los nombres son una propuesta semántica, no una API final. Antes de crear muchos componentes, se validarán en el piloto.

## Contrato de contenido y lenguaje UX

Los componentes **no deben imponer etiquetas como “Fecha”, “Registrar” o “Buscar”** para todos los dominios. La vista que conoce la tarea proporciona el contenido:

```blade
<x-ui.field label="Nombre del curso" hint="Usa el nombre oficial del curso.">
    <x-ui.input name="nombre" />
</x-ui.field>
```

El ejemplo ilustra la separación de responsabilidades, no una implementación ya creada.

La revisión UX deberá acordar un vocabulario institucional: nombres de módulos y secciones, acciones, estados, filtros y confirmaciones. Ese glosario orienta el texto que ocupa los slots; no debe confundirse con el nombre técnico de componentes o rutas.

## Relación con la nomenclatura de rutas

El usuario está revisando las rutas por su cuenta. Este sistema no las renombra ni cambia middleware o permisos. Al integrar componentes, las vistas proporcionan los destinos conforme a la convención acordada —preferentemente mediante helpers/nombres de ruta definidos por el proyecto— y se verifica el contrato resultante. La migración visual se coordinará después de confirmar esa nomenclatura para no introducir enlaces duplicados o transitorios.

## Dependencias que conviene retirar gradualmente

- Bootstrap local por vista: migrar cada patrón validado antes de dejar de cargarlo.
- Font Awesome local por vista: reemplazar gradualmente al aprobar la familia única.
- Estilos `<style>` y atributos `style`: trasladar primero tokens y patrones repetidos a la capa común.
- JavaScript embebido: mover interacciones reutilizables a Alpine/componentes o módulos JS controlados, sin alterar reglas operativas.

No se recomienda una sustitución masiva en un solo cambio.

## Criterios de aceptación del sistema

- Una variante de botón, campo, alerta o badge se ve y se comporta igual entre módulos.
- Las etiquetas son contenido de la vista, tienen asociación accesible y no dependen de placeholders.
- Los estados incluyen texto o nombre accesible, no solo color/icono.
- Los botones de icono tienen nombre accesible y tamaño de interacción apropiado.
- Las tablas definen qué columnas se priorizan en móvil y cómo descubrir el resto.
- Inicio no produce desbordamiento horizontal a 390 px; las tablas con scroll interno muestran un indicio claro.
- Foco de teclado visible y legible; movimiento respeta preferencias del sistema.
- Cambios visuales no cambian URLs, middleware, permisos ni operaciones de negocio.
