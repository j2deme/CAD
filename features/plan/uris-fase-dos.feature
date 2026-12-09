# language: es
Característica: URIs canónicas con compatibilidad legacy
  La fase 2 normaliza las URLs visibles de encuestas, instructor, documentos
  de curso, diplomados y capacitación externa sin romper enlaces existentes.

  Antecedente:
    Dado que los nombres de ruta ya son canónicos
    Y que existen enlaces internos y externos con las URLs anteriores

  Escenario: Abrir la versión canónica
    Dado un usuario con permiso para el módulo
    Cuando abre una URL canónica de la fase 2
    Entonces la aplicación responde con la acción correspondiente
    Y el nombre de ruta canónico sigue resolviendo

  Escenario: Conservar una URL anterior de solo lectura
    Dado un enlace anterior que abre una pantalla
    Cuando se visita la URL anterior
    Entonces la aplicación responde con una redirección permanente
    Y conserva los parámetros y el query string
    Y el destino es la URL canónica

  Escenario: Conservar una URL anterior que envía datos
    Dado un formulario o enlace anterior que envía datos
    Cuando se envía a la URL anterior
    Entonces la misma acción se ejecuta con el método original
    Y la URL anterior sigue disponible

  Escenario: Los parámetros describen el recurso
    Dado una ruta canónica con un recurso identificado
    Cuando se genera la URL
    Entonces el parámetro usa el nombre del modelo
    Y las vistas y controladores usan ese mismo nombre

  Escenario: Las URLs públicas de verificación no cambian
    Dado un documento con QR ya emitido
    Cuando se visita su URL de verificación
    Entonces la URL y el nombre de ruta se conservan sin cambios
