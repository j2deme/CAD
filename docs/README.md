# Documentación del repositorio

Punto de entrada para entender, operar y extender la Plataforma CAD sin tener que reconstruir su historia desde el código. Los documentos profundos ya existentes se conservan como fuente autoritativa; esta sección los indexa y añade la capa técnica que faltaba.

## Mapa por tema

### Arquitectura y desarrollo

| Documento | Para qué sirve |
|---|---|
| [Arquitectura](arquitectura.md) | Stack, estructura de carpetas, módulos, roles, flujos y deuda técnica conocida. |
| [Desarrollo y CI](desarrollo.md) | Entorno local, Docker, seeders, pruebas, workflow de GitHub Actions y checklist previo al push. |
| [API](api.md) | Contrato de la API actual (Sanctum), errores, límites y cómo extenderla. |
| [Decisiones](decisiones.md) | Registro breve de decisiones técnicas y funcionales ya tomadas, con su fuente. |

### Base de datos

| Documento | Para qué sirve |
|---|---|
| [Diccionario de datos](diccionario-datos.md) | Esquema real: tablas, columnas, tipos, índices y claves foráneas. **Autoritativo.** |
| [Aclaraciones de vocabulario](aclaraciones-vocabulario.md) | Propuesta semántica aprobada en bloque. |
| [Auditoría de nomenclatura](auditoria-nomenclatura-base-datos.md) | Diagnóstico previo y hallazgos que motivaron la estandarización. |
| [Plan de estandarización](plan-estandarizacion-base-datos.md) | Historial de los 24 cambios de negocio aplicados y sus pruebas. |

### Rutas

| Documento | Para qué sirve |
|---|---|
| [Auditoría de rutas](auditoria-rutas.md) | Snapshot de rutas, nombres, middleware y referencias internas. |
| [Inventario de rutas](inventario-rutas.csv) | Inventario completo y filtrable. |
| [Plan de transición de rutas](plan-transicion-rutas.md) | Fases 0–4, convenciones de nombres/URIs y estado de cierre. |

Guardarraíl en código: `config/rutas-compatibilidad.php` conserva el mapa de renombres para impedir que reaparezcan nombres retirados.

### Operación y producto

| Documento | Para qué sirve |
|---|---|
| [README raíz](../README.md) | Instalación, requisitos y comandos básicos. |
| [Despliegue](despliegue.md) | Runbook de instalación limpia en producción con Docker y base nueva `CAD`. |
| [Cierre de preproducción](cierre-preproduccion.md) | Decisiones finales, validaciones y condiciones para desplegar. |
| [Documentación operativa en la app](../config/operational-documentation.php) | Mapa de actores, recorridos y procesos que se muestra en `/documentacion`. |
| `features/actual/*.feature` | Escenarios descriptivos del comportamiento actual; se muestran en la página de Documentación. |
| `features/plan/*.feature` | Especificaciones BDD de los cambios planificados o ya implementados. |
| [Rediseño UI/UX](../redesign/README.md) | Auditoría visual, propuesta de componentes y plan de acción. |

## Cómo mantener esta documentación

- **Cambios de rutas:** actualizar `docs/auditoria-rutas.md`, `docs/inventario-rutas.csv` y, si aplica, `docs/plan-transicion-rutas.md`.
- **Cambios de esquema:** actualizar `docs/diccionario-datos.md` y registrar la decisión en `docs/decisiones.md`.
- **Cambios de API:** actualizar `docs/api.md` y las pruebas de `tests/Feature/Auth/` que cubren el contrato.
- **Cambios de flujo o pantallas:** revisar `config/operational-documentation.php` y `features/actual/`; `DocumentacionTest` exige que toda ruta web de negocio esté asociada a un proceso documentado.
- **Nunca** versionar credenciales, correos reales, RFC, CURP ni datos personales en estos documentos ni en los escenarios.
- Los documentos de `docs/` son texto plano en Markdown; no se generan automáticamente a partir del código.
