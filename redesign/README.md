# Rediseño de interfaz y experiencia — Plataforma CAD

Este directorio reúne el diagnóstico visual, la propuesta inicial de un sistema de componentes institucional y el plan para abordarlo gradualmente. Es documentación de trabajo: **no modifica por sí misma la interfaz ni las reglas operativas**.

## Documentos

1. [Auditoría visual inicial](auditoria-visual.md) — hallazgos, evidencia, alcance y limitaciones.
2. [Propuesta de sistema de componentes](sistema-componentes.md) — principios visuales, arquitectura Blade y convenciones para componentes y contenido.
3. [Plan de acción](plan-de-accion.md) — fases, prioridades, criterios de validación y dependencias.

## Dirección acordada hasta ahora

- Conservar Laravel, Blade, Tailwind y Alpine. No introducir React para este rediseño.
- Inspirarse en los principios de shadcn/ui —componentes abiertos, componibles y personalizables—, no copiar su identidad visual.
- Mantener la identidad institucional como requisito; el azul existente y los logotipos oficiales son el punto de partida, no una paleta final aprobada.
- Homogeneizar UI y UX sin confundirlas: los componentes estandarizan presentación e interacción; los nombres de secciones, acciones y flujos requieren además una revisión de lenguaje y operación.
- Los componentes de formulario deben aceptar contenido mediante `label`, `hint`, `error` y slots, en vez de imponer etiquetas de dominio.
- La nomenclatura de rutas es un trabajo paralelo que está realizando el usuario. **Este plan no cambia rutas, nombres de rutas ni permisos.** Se coordinará con esa definición para que la interfaz use los helpers/nombres de ruta acordados.

## Estado de la documentación

- Auditoría automatizada de 39 rutas con participante, instructor y jefatura: completada.
- Revisión inicial de administración exclusiva: pendiente por falta de una sesión de prueba administrativa verificada.
- Decisiones de identidad visual y componentes: propuestas para validar; aún no implementadas.
- Pruebas formales de accesibilidad y sesiones con usuarios: pendientes.
