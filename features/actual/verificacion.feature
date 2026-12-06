# language: es
# Radiografía descriptiva basada en VerificacionPublicaController y rutas públicas.
Característica: Verificación de documentos en el comportamiento actual
  Como persona que recibe un documento de capacitación
  Quiero consultar su verificación
  Para conocer el resultado de su búsqueda

  Escenario: Consultar la verificación sin sesión
    Dado que una persona cuenta con un número de registro de un documento
    Cuando consulta la verificación pública
    Entonces puede realizar la consulta sin iniciar sesión

  Escenario: Consultar un número incompleto
    Dado que el número de registro no identifica un documento
    Cuando se consulta la verificación general
    Entonces se muestra un resultado inválido

  Escenario: Consultar un documento existente
    Dado que existe un documento reconocible por su número de registro
    Cuando se consulta la verificación correspondiente
    Entonces se muestra el resultado de su verificación
