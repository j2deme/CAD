# language: es
Característica: Departamentos y periodos en el comportamiento actual
  Como persona autorizada para consultar o mantener la organización
  Quiero revisar departamentos y periodos
  Para relacionar cursos con sus áreas y periodos

  Escenario: Asignar una jefatura a un departamento
    Dado que existe una persona con rol de jefatura que no encabeza otro departamento
    Cuando se crea o actualiza el departamento con esa jefatura
    Entonces el departamento queda asociado a la persona

  Escenario: Evitar asignar la misma jefatura a dos departamentos
    Dado que la persona ya encabeza otro departamento
    Cuando se intenta asignarla a un departamento distinto
    Entonces la operación se rechaza

  Escenario: Conservar departamento con relaciones
    Dado que un departamento tiene jefatura, cursos o personas adscritas
    Cuando se intenta eliminarlo
    Entonces el departamento se conserva y se muestra el motivo

  Escenario: Registrar periodo
    Dado que la persona autorizada captura nombre, año y trimestre válidos
    Cuando registra el periodo
    Entonces el periodo queda disponible para asociar cursos

  Escenario: Consultar cursos de un periodo
    Dado que un periodo tiene cursos asociados
    Cuando se consulta el detalle del periodo
    Entonces se muestran los cursos relacionados

  Escenario: Conservar periodo con cursos asociados
    Dado que un periodo tiene cursos asociados
    Cuando se intenta eliminarlo
    Entonces el periodo se conserva y se informa el motivo
