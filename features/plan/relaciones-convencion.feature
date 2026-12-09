# language: es
Característica: Las relaciones Eloquent siguen la convención de nombres
  Como responsable de la plataforma
  Quiero que los métodos de relación usen nombres claros y consistentes
  Para que el código refleje el modelo que devuelve cada relación

  Antecedente:
    Dado que las tablas físicas y sus nombres ya están definidos
    Y que las relaciones actuales funcionan

  Escenario: Consultar las inscripciones de un curso
    Dado un curso con participantes inscritos
    Cuando se consultan sus inscripciones
    Entonces se obtienen los mismos registros que antes

  Escenario: Consultar las asignaciones de instructor de un curso
    Dado un curso con instructores asignados
    Cuando se consultan sus asignaciones
    Entonces se obtienen los mismos registros que antes

  Escenario: Consultar los datos generales de una cuenta
    Dado una cuenta con datos generales
    Cuando se consultan sus datos generales
    Entonces se obtiene el mismo registro que antes

  Escenario: Consultar las solicitudes de instructor de un diplomado
    Dado un diplomado con solicitudes de instructor
    Cuando se consultan sus solicitudes de instructor
    Entonces se obtienen los mismos registros que antes

  Escenario: La tabla física no cambia
    Dado que las relaciones se renombran
    Cuando se ejecutan las consultas
    Entonces las tablas siguen llamándose igual
    Y las columnas y los datos se conservan
