# language: es
# Radiografía descriptiva basada en SolicitarCursoController, CursoController y rutas.
Característica: Detección de Necesidades de Capacitación (DNC) en el comportamiento actual
  Como jefatura de departamento o área de capacitación
  Quiero conocer cómo se gestionan las solicitudes de capacitación
  Para revisar el flujo desde la necesidad hasta su atención

  Escenario: Registrar una necesidad de capacitación
    Dado que una jefatura tiene un departamento asignado y una solicitud con datos completos
    Cuando registra la solicitud
    Entonces la solicitud queda asociada al departamento y al usuario solicitante

  Escenario: Registrar el detalle cuando el origen es Otro
    Dado que una jefatura captura una solicitud con origen Otro
    Cuando escribe el texto adicional que explica ese origen
    Entonces la solicitud se guarda con el origen y su detalle

  Escenario: Rechazar el origen Otro sin detalle
    Dado que una jefatura captura una solicitud con origen Otro
    Cuando intenta guardarla sin escribir el texto adicional
    Entonces el sistema rechaza el registro y solicita el detalle

  Escenario: Registrar una solicitud sin departamento
    Dado que la jefatura no tiene departamento asignado
    Cuando intenta registrar una solicitud
    Entonces la solicitud se rechaza y se informa el motivo

  Escenario: Consultar una solicitud de otra persona
    Dado que una solicitud pertenece a otra persona
    Cuando una jefatura intenta consultar su detalle
    Entonces el acceso se rechaza

  Escenario: Eliminar una solicitud pendiente propia
    Dado que una jefatura tiene una solicitud propia en estatus pendiente
    Cuando elimina la solicitud
    Entonces la solicitud deja de estar registrada definitivamente

  Escenario: Archivar una solicitud negada propia
    Dado que una jefatura tiene una solicitud propia en estatus negado
    Cuando archiva la solicitud
    Entonces la solicitud deja de aparecer en su listado activo
    Y la solicitud permanece conservada en el historial

  Escenario: No eliminar ni archivar una solicitud aceptada
    Dado que una jefatura tiene una solicitud propia en estatus aceptado
    Cuando intenta eliminarla o archivarla
    Entonces el sistema rechaza la acción
    Y la solicitud permanece registrada sin cambios

  Escenario: No eliminar ni archivar una solicitud ajena
    Dado que existe una solicitud registrada por otra persona
    Cuando una jefatura intenta retirarla
    Entonces el sistema rechaza la acción
    Y la solicitud permanece registrada sin cambios

  Escenario: Ver las acciones disponibles según el estatus en Mis solicitudes
    Dado que una jefatura tiene solicitudes propias pendiente, negada y aceptada
    Cuando consulta Mis solicitudes
    Entonces ve Eliminar en la solicitud pendiente
    Y ve Archivar en la solicitud negada
    Y conserva Ver detalles en las tres solicitudes
    Y no ve acciones de retiro en la solicitud aceptada

  Escenario: El listado administrativo omite las solicitudes archivadas
    Dado que existe una solicitud negada que fue archivada
    Cuando administración o CAD consulta el listado general de solicitudes
    Entonces la solicitud archivada no aparece en el listado activo

  Escenario: Revisar solicitudes de capacitación
    Dado que el usuario tiene un rol de administración o CAD
    Cuando consulta las solicitudes de capacitación
    Entonces puede revisar el listado general de solicitudes

  Escenario: Registrar un curso desde una solicitud
    Dado que existe una solicitud de capacitación
    Cuando administración o CAD registra un curso asociado a ella
    Entonces la solicitud se marca como aceptada
