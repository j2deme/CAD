# language: es
# Radiografía descriptiva basada en SolicitarCursoController, CursoController y rutas.
Característica: Necesidades de capacitación en el comportamiento actual
  Como jefatura de departamento o área de capacitación
  Quiero conocer cómo se gestionan las solicitudes de curso
  Para revisar el flujo desde la necesidad hasta su atención

  Escenario: Registrar una necesidad de capacitación
    Dado que una jefatura tiene un departamento asignado y una solicitud con datos completos
    Cuando registra la solicitud
    Entonces la solicitud queda asociada al departamento y al usuario solicitante

  Escenario: Registrar una solicitud sin departamento
    Dado que la jefatura no tiene departamento asignado
    Cuando intenta registrar una solicitud
    Entonces la solicitud se rechaza y se informa el motivo

  Escenario: Consultar una solicitud de otra persona
    Dado que una solicitud pertenece a otra persona
    Cuando una jefatura intenta consultar su detalle
    Entonces el acceso se rechaza

  Escenario: Eliminar una solicitud propia
    Dado que una jefatura tiene una solicitud propia
    Cuando elimina la solicitud
    Entonces la solicitud deja de estar registrada

  Escenario: Revisar solicitudes de capacitación
    Dado que el usuario tiene un rol de administración o CAD
    Cuando consulta las solicitudes de capacitación
    Entonces puede revisar el listado general de solicitudes

  Escenario: Registrar un curso desde una solicitud
    Dado que existe una solicitud de capacitación
    Cuando administración o CAD registra un curso asociado a ella
    Entonces la solicitud se marca como aceptada
