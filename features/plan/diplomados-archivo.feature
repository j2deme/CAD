# language: es
Característica: Archivo lógico de diplomados
  Como responsable de la gestión de diplomados
  Quiero archivar los diplomados con historial en lugar de borrarlos
  Para conservar solicitudes, folios, constancias y verificación pública

  Antecedente:
    Dado que un diplomado puede tener solicitudes, módulos y calificaciones
    Y que borrarlo físicamente perdería su historial y sus folios

  Escenario: Un diplomado con solicitudes se archiva en lugar de borrarse
    Dado un diplomado con solicitudes registradas
    Cuando un administrador intenta eliminarlo
    Entonces el diplomado queda archivado
    Y sus solicitudes siguen existiendo

  Escenario: Un diplomado archivado conserva la verificación pública
    Dado un diplomado archivado con un folio aprobado
    Cuando se consulta el folio en la verificación pública
    Entonces el documento se muestra como válido

  Escenario: Un diplomado archivado puede restaurarse
    Dado un diplomado archivado
    Cuando un administrador lo restaura
    Entonces el diplomado vuelve a la gestión activa

  Escenario: Un diplomado archivado sin historial puede purgarse
    Dado un diplomado archivado sin solicitudes, módulos ni calificaciones
    Cuando un administrador lo purga
    Entonces el diplomado desaparece definitivamente

  Escenario: Un diplomado archivado con historial no puede purgarse
    Dado un diplomado archivado con solicitudes
    Cuando un administrador intenta purgarlo
    Entonces la operación se rechaza
    Y el diplomado sigue archivado

  Escenario: Un diplomado sin dependencias se elimina físicamente
    Dado un diplomado sin solicitudes, módulos ni calificaciones
    Cuando un administrador lo elimina
    Entonces el diplomado desaparece de la base de datos

  Escenario: Un diplomado archivado conserva sus constancias
    Dado un diplomado archivado con una solicitud aprobada
    Cuando un administrador genera la constancia
    Entonces el documento PDF se genera correctamente
