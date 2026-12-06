# language: es
# Radiografía descriptiva basada en DiplomadosController, SolicitudesController, ModuloController y rutas.
Característica: Diplomados en el comportamiento actual
  Como participante, instructor o responsable de capacitación
  Quiero conocer cómo se ofrece y gestiona un diplomado
  Para revisar las solicitudes y el seguimiento de sus módulos

  Escenario: Consultar la oferta vigente
    Dado que un diplomado se encuentra dentro de sus fechas de oferta
    Cuando una persona autenticada consulta la oferta
    Entonces el diplomado aparece en el listado

  Escenario: Solicitar un diplomado como participante
    Dado que la persona tiene perfil de participante y no tiene una solicitud para el diplomado
    Y adjunta una carta compromiso válida
    Cuando envía su solicitud
    Entonces la solicitud queda registrada

  Escenario: Evitar una solicitud duplicada de participante
    Dado que el participante ya tiene una solicitud para un diplomado
    Cuando intenta solicitarlo nuevamente
    Entonces se le informa que ya lo solicitó

  Escenario: Aceptar una solicitud de participante
    Dado que existe una solicitud de participante para un diplomado
    Cuando una persona autorizada para gestionarla la acepta
    Entonces la solicitud queda aceptada
    Y se preparan las calificaciones de los módulos existentes

  Escenario: Negar una solicitud de participante
    Dado que existe una solicitud de participante para un diplomado
    Cuando una persona autorizada para gestionarla la niega
    Entonces la solicitud queda negada

  Escenario: Consultar diplomados en curso como participante
    Dado que la solicitud del participante está aceptada
    Y la fecha actual está dentro de las fechas de realización del diplomado
    Cuando consulta sus diplomados en curso
    Entonces el diplomado aparece en el listado

  Escenario: Consultar diplomados terminados como participante
    Dado que la solicitud del participante está aceptada
    Y la fecha de terminación del diplomado ya pasó
    Cuando consulta sus diplomados terminados
    Entonces el diplomado aparece en el listado

  Escenario: Gestionar diplomados y solicitudes
    Dado que el usuario tiene un rol de administración, CAD, jefatura de departamento o subdirección académica
    Cuando accede a la gestión de diplomados
    Entonces puede acceder a la gestión de diplomados, módulos y solicitudes

  Escenario: Consultar diplomados asignados al instructor
    Dado que el instructor tiene una solicitud aceptada para un diplomado
    Y la fecha actual está dentro de sus fechas de realización
    Cuando consulta sus diplomados en curso
    Entonces el diplomado aparece en el listado
