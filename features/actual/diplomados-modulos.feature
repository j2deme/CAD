# language: es
Característica: Módulos y constancias de diplomados en el comportamiento actual
  Como instructor o responsable de gestionar diplomados
  Quiero consultar módulos, registrar calificaciones y emitir constancias
  Para dar seguimiento a las personas aceptadas

  Escenario: Registrar un módulo
    Dado que existe un diplomado y un instructor aceptado
    Cuando la persona autorizada registra un módulo con fechas válidas
    Entonces el módulo queda asociado al diplomado y al instructor
    Y se preparan calificaciones pendientes para participantes aceptados

  Escenario: Consultar un módulo como instructor
    Dado que el instructor tiene una solicitud aceptada para el diplomado
    Cuando consulta el detalle de un módulo
    Entonces ve participantes que no aparecen reprobados en módulos anteriores

  Escenario: Registrar una calificación de módulo
    Dado que existe una calificación pendiente para participante y módulo
    Cuando el instructor registra la calificación
    Entonces la calificación queda guardada

  Escenario: Asignar número de registro
    Dado que la solicitud de participante o instructor fue aceptada
    Cuando administración o CAD asigna un número disponible
    Entonces el número queda asociado a la solicitud

  Escenario: Asignar un número repetido
    Dado que el número de registro ya está asociado a una solicitud
    Cuando administración o CAD intenta usarlo de nuevo
    Entonces la plataforma rechaza la asignación

  Escenario: Emitir constancia de solicitud aceptada
    Dado que existe una solicitud aceptada de participante o instructor
    Cuando administración o CAD genera la constancia
    Entonces se produce el documento con su información de verificación

  Escenario: Emitir constancia de solicitud no aceptada
    Dado que existe una solicitud pendiente o negada
    Cuando se intenta generar la constancia
    Entonces la operación no encuentra una solicitud aceptada para emitir
