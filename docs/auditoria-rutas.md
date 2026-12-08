# Auditoría del inventario de rutas

**Corte del inventario:** 5 de diciembre de 2026  
**CSV completo:** [inventario-rutas.csv](inventario-rutas.csv)

Este documento registra las rutas tal como las resuelve Laravel hoy. Sirve de base para proponer una convención; **no cambia nombres ni URLs, y todavía no propone nombres nuevos**.

## Alcance y conteo

La captura se obtuvo del listado ejecutable de rutas, no solo contando declaraciones en los archivos fuente:

| Grupo | Definiciones |
|---|---:|
| Rutas web de la aplicación | **137** |
| Ruta API de cuenta de la aplicación | **1** |
| Rutas de infraestructura (Ignition y Sanctum) | **4** |
| Total que muestra `route:list` | **142** |

Las cuatro de infraestructura son tres rutas de diagnóstico de Ignition y la ruta CSRF de Sanctum. La ruta base `/api/user` sí se incluye en el CSV, separada del inventario web operativo.

De las 138 rutas propias de la aplicación, **134 tienen nombre y 4 no**: la entrada `/`, el envío de inicio de sesión, el envío de confirmación de contraseña y `/api/user`. El listado cuenta `GET|HEAD` como una definición; en el resumen por verbo se expresa como GET.

| Método | Rutas propias |
|---|---:|
| GET (incluye HEAD) | 82 |
| POST | 25 |
| PUT | 21 |
| PATCH | 1 |
| DELETE | 9 |
| **Total** | **138** |

## Qué contiene el CSV

Cada fila representa una ruta propia (web o API) resuelta por Laravel e incluye:

- módulo o área funcional aproximada;
- método HTTP y URI actual;
- nombre actual de ruta;
- propósito aproximado, inferido de la acción asociada;
- middleware de sesión, middleware de rol y otras condiciones de entrada declaradas en la ruta;
- controlador y acción que atienden la solicitud;
- referencias literales encontradas a `route()` y `routeIs()` en vistas, controladores y pruebas, con archivo y línea.

La columna de referencias es una búsqueda estática. **“Ninguna referencia literal encontrada” no demuestra que la ruta esté muerta**: puede existir una referencia dinámica o un flujo externo no incluido en esos archivos. Asimismo, el middleware de la tabla refleja la protección de la ruta; no resume todas las condiciones que el controlador puede comprobar después.

## Organización actual

- `routes/web.php` concentra inicio, perfil, cursos, DNC, administración, capacitación externa, diplomados y verificación pública. Los grupos suelen organizarse por sesión y rol; capacitación externa y diplomados también usan prefijos de módulo.
- `routes/auth.php` agrupa inicio/cierre de sesión, verificación de correo, recuperación de contraseña y confirmación de contraseña.
- `routes/api.php` contiene el flujo base de usuario autenticado de la API; se separa del inventario web operativo.
- Periodos y departamentos usan rutas de recurso; gran parte del resto se define operación por operación.

La estructura, por tanto, mezcla organización **por módulo, por rol y por tipo de operación**. Algunas funciones relacionadas quedan en grupos distintos, por lo que la lectura del archivo no siempre refleja un flujo de principio a fin.

## Referencias desde menús, vistas y lógica interna

La navegación normalmente consume **nombres de ruta**, no URLs escritas directamente. En la revisión estática de las vistas Blade se encontraron 147 atributos `href` y 70 `action` con el helper `route()`. En los layouts principales de navegación también se generan los destinos con nombres de ruta.

En todo `resources/views` solo se encontró una URL interna escrita directamente en un atributo de enlace: `/`, en la vista de folio inválido. Además, existen referencias de redirección literal que conviene incluir en una migración:

| Referencia actual | Ubicación | Uso |
|---|---|---|
| `/inicio` | `routes/web.php` | Redirección de la entrada raíz cuando hay sesión |
| `RouteServiceProvider::HOME = '/inicio'` | `app/Providers/RouteServiceProvider.php` | Destino central de flujos de autenticación |
| `/` | `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | Destino después de cerrar sesión |
| `/` | `app/Http/Controllers/ProfileController.php` | Destino después de eliminar la cuenta |
| `/` | `resources/views/validacion/folio-invalido.blade.php` | Enlace de regreso |

La búsqueda encontró **276 llamadas literales** a `route()`/`routeIs()` en 71 archivos fuente (243 llamadas a `route()`, 33 a `routeIs()`). Estas incluyen enlaces, formularios, redirecciones y comparaciones para el estado activo del menú; se excluyeron llamadas al método `$request->route()` que consulta parámetros de una solicitud, no nombres de rutas, y enlaces comentados. El CSV conecta las referencias de cada nombre con su ruta registrada.

**Referencia activa sin ruta correspondiente:** no se encontraron llamadas literales a `route()` cuyo nombre no exista en el inventario. Sí aparecen siete comparaciones `routeIs('dashboard')` en el menú principal y su versión móvil, pero no hay una ruta registrada con ese nombre. Esto no cambia el destino del enlace, aunque puede impedir que se marque como sección activa.

## Convenciones y divergencias observadas

### URIs

- **23 de 138 URIs propias contienen mayúsculas**, por ejemplo `/CursosDisponibles`, `/CursoTerminado/{id}` y `/MisSolicitudes`; el resto usa principalmente minúsculas.
- Se mezclan rutas centradas en recursos (`/periodos/{periodo}`) con rutas de acción (`/CursoTerminar/{curso}`, `/SolicitarCursos`).
- Los 18 nombres de parámetros incluyen formas genéricas (`{id}`), snake_case (`{curso_id}`) y camelCase (`{participanteInscrito}`).

### Nombres de ruta

- Predomina el punto para separar áreas o acciones (`profile.edit`, `diplomados.oferta`), pero también hay guiones bajos (`cursos_cursando.index`) y nombres con mayúsculas/camelCase (`capacitacionesext.actualizarStatus`, `diplomados.guardarRegistro`).
- En los **134 nombres de ruta**, 129 contienen puntos, 36 guiones bajos y 5 mayúsculas; estas formas se superponen. Hay una base de nombres por área, pero no una convención única para sus segmentos.
- El prefijo del módulo no es consistente: la capacitación externa existe con nombres bajo `externa.*` y `capacitacionesext.*`; diplomados tiende a usar `diplomados.*`, aunque conserva un alias global para asignación de registros.
- El nombre no siempre expresa el mismo sustantivo que el URI o la acción. Por ejemplo, `terminar_cursos.update` apunta a una acción cuya URI comienza `CursoTerminar`.

Las categorías de estilo se superponen: una ruta puede contener puntos y guiones bajos a la vez. No deben sumarse como categorías exclusivas.

## Duplicados y aliases a revisar

1. `GET /Cursos` está declarado dos veces, en `routes/web.php:137` y `routes/web.php:138`, con el mismo controlador y nombre. El registro ejecutable de Laravel solo muestra una ruta resultante.
2. `/CursosDocente` y `/CursosDisponibles` apuntan a la misma acción de listado del participante. Confirmar si ambos nombres/URIs son necesarios o si uno es compatibilidad histórica.
3. Capacitación externa tiene **nueve pares de operaciones equivalentes**: rutas actuales bajo `/externa/...` y rutas compatibles bajo `/capacitacionesext/...`. El código marca el segundo conjunto como compatibilidad; algunas vistas todavía lo usan. La migración no debería retirarlo sin verificar cada consumidor y los enlaces externos ya distribuidos.
4. La asignación de número de registro en diplomados aparece como `/diplomados/guardar-registro` y como `/guardar-numero-registro`, con nombres diferentes y una acción que delega en la otra.
5. **Autorización más débil en los alias (corregido el 2026-12-08):** los 26 alias legacy de usuarios, solicitudes DNC y cursos se declararon solo bajo `auth`, mientras sus rutas vigentes exigen rol. Se alinearon uno a uno con el middleware de su destino sin cambiar URIs ni métodos; ver `docs/plan-transicion-rutas.md`, sección 6.6.

Las declaraciones con el mismo path pero distintos verbos —por ejemplo, `/profile` GET/PATCH/DELETE— son operaciones distintas, no duplicados.

## Nombres sin referencia literal detectada

El CSV señala diez rutas con nombre para las que el escaneo no encontró `route()` o `routeIs()` literal en vistas, controladores o pruebas: `solicitarcursos.destroy`, `capacitacionesext.index`, `capacitacionesext.actualizarFolio`, `capacitacionesext.actualizarStatus`, `capacitacionesext.create`, `guardar.numero.registro`, `password.reset`, `verificacion.diploma`, `verification.notice` y `verification.verify`.

Entre ellas hay aliases de compatibilidad y flujos generados por Laravel (verificación/restablecimiento); otras requieren confirmar si todavía forman parte del recorrido, si se invocan dinámicamente o si simplemente no se usan. No se clasifican automáticamente como rutas obsoletas: antes habría que comprobar los menús, formularios, enlaces enviados a usuarios e integraciones externas.

## Lectura para la propuesta de convención

La evidencia apunta a tres conclusiones:

1. **Los menús ya usan mayormente nombres de ruta**; el mayor problema no parece ser que tengan URLs estáticas, sino que los nombres y los patrones han cambiado con el tiempo.
2. **Los consumidores están desacoplados de la URI cuando usan `route()`**, pero siguen acoplados al nombre actual. Al cambiar una URI puede bastar con modificar la definición; al cambiar un nombre hay que actualizar cada consumidor incluido en el CSV.
3. **Los aliases deben tratarse como compatibilidad hasta probar lo contrario**. Una migración segura debería proponer nombres y URIs canónicos, actualizar referencias internas por etapa y conservar temporalmente las rutas antiguas con una estrategia aprobada.

El inventario es la línea base. La convención nueva y la decisión de retirar aliases quedan para la siguiente etapa de revisión; no se han aplicado cambios de rutas en esta auditoría.
