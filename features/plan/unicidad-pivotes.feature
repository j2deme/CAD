# language: es
Característica: Unicidad de las tablas pivote
  Como responsable de la integridad de los datos
  Quiero que un participante o instructor no se repita en el mismo curso
  Para que las inscripciones y asignaciones representen hechos únicos

  Antecedente:
    Dado que un curso puede replicarse en otro periodo con otro número de registro
    Y que un participante puede tomar cursos distintos aunque compartan nombre
    Y que un instructor puede impartir cursos distintos

  Escenario: Un participante se inscribe una sola vez en un curso
    Dado un participante y un curso sin inscripción previa
    Cuando el participante se inscribe
    Entonces la inscripción se registra una vez

  Escenario: Rechazar la segunda inscripción del mismo participante
    Dado un participante ya inscrito en un curso
    Cuando intenta inscribirse otra vez en el mismo curso
    Entonces no se crea una segunda inscripción
    Y se indica que ya está inscrito

  Escenario: Permitir al mismo participante en cursos distintos
    Dado un participante inscrito en un curso
    Cuando se inscribe en otro curso con distinto número de registro
    Entonces ambas inscripciones existen

  Escenario: Rechazar la asignación duplicada de un instructor
    Dado un instructor ya asignado a un curso
    Cuando se intenta asignar otra vez al mismo curso
    Entonces no se crea una segunda asignación

  Escenario: Permitir al mismo instructor en cursos distintos
    Dado un instructor asignado a un curso
    Cuando se le asigna otro curso con distinto número de registro
    Entonces ambas asignaciones existen

  Escenario: La reversión retira la restricción de unicidad
    Dado un esquema con los índices únicos de los pivotes
    Cuando se revierte el lote
    Entonces los índices únicos dejan de existir
