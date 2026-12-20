# Auditoría del inventario de rutas

**Corte final:** 18 de diciembre de 2026 (cierre de la fase 3)  
**Línea base original:** 5 de diciembre de 2026 (`4089c4b`)  
**CSV completo:** [inventario-rutas.csv](inventario-rutas.csv)

Este documento registra las rutas tal como las resuelve Laravel tras cerrar la fase 3 del [plan de transición](plan-transicion-rutas.md). El inventario CSV se regeneró el 18 de diciembre sobre el listado ejecutable de rutas: ya no contiene aliases legacy ni URIs anteriores.

## Alcance y conteo

La captura se obtuvo de `php artisan route:list --json`, no solo contando declaraciones en los archivos fuente:

| Grupo | Definiciones |
|---|---:|
| Rutas web propias de la aplicación | **129** |
| Ruta API de cuenta de la aplicación | **1** |
| Rutas de infraestructura (Ignition y Sanctum) | **4** |
| Total que muestra `route:list` | **134** |

Las cuatro de infraestructura son tres rutas de diagnóstico de Ignition y la ruta CSRF de Sanctum. La ruta base `/api/user` sí se incluye en el CSV, separada del inventario web operativo.

De las 130 rutas propias, **127 tienen nombre y 3 no**: `POST /login`, `POST /confirm-password` y `GET /api/user`. La raíz `/` ya tiene el nombre `home`. El listado cuenta `GET|HEAD` como una definición.

| Método | Rutas propias |
|---|---:|
| GET (incluye HEAD) | 75 |
| POST | 22 |
| PUT | 21 |
| PUT\|PATCH | 2 |
| PATCH | 1 |
| DELETE | 9 |
| **Total** | **130** |

## Qué contiene el CSV

Cada fila representa una ruta propia (web o API) resuelta por Laravel e incluye:

- módulo o área funcional aproximada;
- método HTTP y URI actual;
- nombre actual de ruta;
- propósito aproximado, inferido de la acción asociada;
- middleware de sesión, middleware de rol y otras condiciones de entrada declaradas en la ruta;
- controlador y acción que atienden la solicitud;
- referencias literales encontradas a `route()` y `routeIs()` en vistas, controladores, rutas y pruebas, con archivo y línea.

La columna de referencias es una búsqueda estática: expande comodines como `routeIs('diplomados.*')`. **“Ninguna referencia literal encontrada” no demuestra que la ruta esté muerta**: puede existir una referencia dinámica o un flujo externo. Asimismo, el middleware de la tabla refleja la protección de la ruta; no resume todas las condiciones que el controlador puede comprobar después.

## Estado final del inventario

- **URIs con mayúsculas:** 0. Todas usan minúsculas y `kebab-case`; los parámetros son singulares y basados en el modelo (`{curso}`, `{solicitud}`, `{diplomado}`, `{modulo}`, `{participante}`, `{instructor}`, `{usuario}`…), salvo los contratos de framework (`{id}`, `{token}`, `{hash}`).
- **Nombres legacy:** 0. Los 88 nombres `legacy.*` y sus 81 URIs únicas se retiraron en la fase 3 junto con 51 métodos públicos `*Legacy` y 5 helpers privados `redirectLegacy`.
- **Duplicados por método + URI:** 0. La declaración duplicada de `GET /Cursos`, detectada en la auditoría original, se eliminó en la fase 0.
- **Parámetros distintos:** 17 (`anio`, `curso`, `departamento`, `diplomado`, `hash`, `id`, `inscripcion`, `instructor`, `modulo`, `numero`, `participante`, `periodo`, `registro`, `solicitud`, `tipo`, `token`, `usuario`).
- **Referencias internas:** la navegación usa nombres de ruta; se encontraron 523 llamadas literales únicas a `route()`/`routeIs()` (490 `route()`, 33 `routeIs()`) en 106 archivos. Al expandir los comodines `routeIs('área.*')`, el CSV asocia 573 referencias ruta→llamada.
- **Rutas con nombre sin referencia literal:** solo `password.reset` y `verification.verify`. Son flujos de framework/correo y se conservan congelados. También quedan sin referencia literal los tres nombres ausentes (`POST /login`, `POST /confirm-password` y `GET /api/user`) por ser contratos de framework o fuera de alcance.

### Convenciones de nombres y URIs

- `routes/web.php` agrupa las rutas por sesión, rol y módulo; capacitación externa y diplomados usan prefijos de módulo.
- `routes/auth.php` conserva los nombres y URIs de Laravel para autenticación, verificación y recuperación de contraseña.
- `routes/api.php` contiene el flujo base de usuario autenticado de la API; queda separado del inventario web operativo.
- Las URLs públicas de verificación `/verificar-*` conservan nombre y URI porque son contratos impresos en constancias, reconocimientos y diplomas.

## Hallazgos resueltos durante la transición

1. **Higiene previa (fase 0):** se eliminó la declaración duplicada de `/Cursos`; se corrigieron las siete comparaciones `routeIs('dashboard')` sin ruta registrada; se reemplazaron redirecciones literales por rutas nombradas; se corrigió el enlace fijo de `folio-invalido.blade.php`; y se convirtieron los closures de `/`, `/externa` y `/diplomados` (más la base de API) a acciones de controlador para habilitar `route:cache`.
2. **Nombres canónicos y normalización (fases 1 y 2):** los consumidores internos se actualizaron en el mismo cambio que cada renombre; las URIs antiguas quedaron como aliases temporales con autorización alineada a su ruta vigente. Ese historial está en `config/rutas-compatibilidad.php` (`renamed` y `uris`) y en `tests/Feature/Rutas/RenombresRutasTest.php`.
3. **Retiro de aliases (fase 3):** se retiraron los 88 aliases `legacy.*` y sus redirecciones. No hubo ventana de 60 días ni telemetría porque la plataforma nunca estuvo en producción y no existen QR ni enlaces públicos apuntando a las URIs retiradas (notas del 9 de diciembre en [aclaraciones-vocabulario.md](aclaraciones-vocabulario.md)). Las rutas públicas de verificación y los contratos de autenticación se conservaron congelados.
4. **Hallazgo sobre `DELETE /solicitudes/{solicitud}` (`solicitudes.destroy`):** la ruta canónica y la acción `SolicitarCursoController@destroy` se conservaron y están cubiertas por `RutasCanonicasTest` y `SolicitudesArchivoHttpTest`. El botón que había desaparecido de `Mis solicitudes` en `ce81364` se recuperó el 2026-12-18: en solicitudes pendientes propias muestra `Eliminar` (borrado físico), en negadas propias muestra `Archivar` (borrado lógico con `deleted_at`) y en aceptadas no ofrece retiro; el servidor comprueba propiedad y estatus y rechaza aceptadas o ajenas. Los listados activos omiten las archivadas.

## Guardarraíles vigentes

La suite `tests/Feature/Rutas` queda como red de seguridad de la transición:

- `InvariantesRutasTest`: nombres únicos, sin duplicados método+URI, cero URIs con mayúsculas, rutas públicas/de autenticación presentes y ninguna ruta `dashboard`.
- `ReferenciasRutasTest`: toda referencia literal a `route()`/`routeIs()` apunta a una ruta o patrón existente y el código no usa los nombres renombrados.
- `RenombresRutasTest`: los nombres canónicos conservan método y URI esperados; las acciones de calificaciones usan `PUT`, los nombres anteriores siguen sin estar registrados y el mapa histórico apunta a rutas existentes.
- `RutasRetiradasTest`: no existe ningún nombre `legacy.*`, ninguna URI retirada reaparece y las URLs antiguas de muestra responden 404.
- `RutasCanonicasTest`: las acciones canónicas de activar/desactivar usuarios y de negar/eliminar solicitudes funcionan con sus roles.
- `HumoModulosTest`: las páginas públicas y los módulos principales responden con sesión administrativa.
- `route:cache` y `route:clear` se validan dentro del contenedor.

## Deuda externa a las rutas

La suite completa queda en **219 pruebas aprobadas y 2279 aserciones**, sin fallos. Las antiguas pruebas heredadas de Breeze (`EmailVerificationTest`, `RegistrationTest` y `ProfileTest`) se actualizaron a la aplicación real: esquema con `email_verified_at` y `datos_generales.nombre`, registro público deshabilitado con alta autenticada para administración/CAD y verificación de correo rehabilitada. Las pruebas nuevas cubren archivo de solicitudes, origen DNC “Otro”, escenarios operativos de seeders, catálogos y transiciones, vínculo DNC→curso, cuentas inactivas y semántica de encuestas y jefatura.

## Lectura final

1. Los consumidores internos usan nombres de ruta; las URIs ya son canónicas y no hay aliases legacy activos.
2. Los contratos públicos (verificación, autenticación, perfil) permanecen congelados y con pruebas de presencia/contrato.
3. La compatibilidad histórica se conserva solo como registro declarativo en `config/rutas-compatibilidad.php`, sin resolución en runtime, y los guardarraíles impiden reintroducir la deuda retirada.
