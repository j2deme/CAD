# language: es
Característica: Nombres canónicos sin cambiar URLs
  La fase 1 renombra las rutas internas y actualiza a sus consumidores
  sin modificar las URIs visibles.

  Escenario: Un módulo usa nombres canónicos
    Dado que un módulo fue migrado a la convención de nombres
    Cuando se registra la ruta
    Entonces su nombre sigue el formato área.recurso.acción
    Y conserva su URI y su método HTTP

  Escenario: El código interno ya no usa nombres anteriores
    Dado que un nombre de ruta fue reemplazado por su canónico
    Cuando se ejecuta el escaneo de referencias
    Entonces no hay llamadas a route() o routeIs() con el nombre anterior
    Y las pruebas de humo siguen pasando

  Escenario: Un renombre no altera la URL pública
    Dado que una URL ya estaba distribuida
    Cuando se renombra internamente su ruta
    Entonces la URL sigue resolviendo al mismo controlador
    Y no se introduce una redirección innecesaria
