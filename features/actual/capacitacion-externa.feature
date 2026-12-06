# language: es
# Radiografía descriptiva basada en RegistroCapacitacionesExtController, ConstanciaController y rutas.
Característica: Capacitación externa en el comportamiento actual
  Como persona que registra o revisa capacitación externa
  Quiero conocer el recorrido de un registro
  Para revisar su validación, rechazo y constancia

  Escenario: Registrar capacitación externa
    Dado que una persona autenticada captura los datos requeridos y una evidencia PDF válida
    Y la capacitación tiene al menos 30 horas
    Cuando registra la capacitación
    Entonces el registro queda asociado al correo de la persona que lo capturó

  Escenario: Destino después de registrar capacitación externa
    Dado que una persona autenticada sin rol de gestión tiene datos válidos para registrar una capacitación externa
    Cuando registra la capacitación
    Entonces el registro se guarda y el sistema la dirige al listado general
    Y ese listado requiere un rol de gestión

  Escenario: Consultar capacitaciones propias
    Dado que una persona autenticada ha capturado capacitaciones externas
    Cuando consulta sus capacitaciones
    Entonces se muestran los registros asociados a su correo

  Escenario: Eliminar una capacitación pendiente propia
    Dado que una capacitación propia está pendiente y no tiene folio
    Cuando la persona que la capturó la elimina
    Entonces el registro se elimina

  Escenario: Conservar una capacitación rechazada o validada
    Dado que una capacitación está rechazada o validada
    Cuando se intenta eliminar
    Entonces la eliminación se rechaza

  Escenario: Consultar el listado general
    Dado que el usuario tiene un rol de administración, CAD, jefatura de departamento o subdirección académica
    Cuando consulta el listado general de capacitación externa
    Entonces puede revisar los registros

  Escenario: Validar una capacitación con folio
    Dado que administración o CAD revisa una capacitación externa
    Cuando registra un folio aceptado
    Entonces la capacitación queda validada

  Escenario: Rechazar una capacitación externa
    Dado que administración o CAD revisa una capacitación externa
    Cuando la rechaza
    Entonces la capacitación queda rechazada y sin folio

  Escenario: Generar constancia de una capacitación pendiente
    Dado que una capacitación pendiente no tiene folio
    Cuando administración o CAD genera su constancia
    Entonces se asigna un folio y la capacitación queda validada

  Escenario: Generar constancia de una capacitación rechazada
    Dado que una capacitación está rechazada
    Cuando administración o CAD intenta generar su constancia
    Entonces la generación se rechaza
