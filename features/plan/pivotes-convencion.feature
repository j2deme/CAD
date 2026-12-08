# language: es
Característica: Renombrar las tablas pivote a la convención de Laravel
  Como responsable de la base de datos
  Quiero que las tablas de inscripción y asignación usen el nombre convencional
  Para que el esquema y los modelos hablen el mismo idioma sin perder datos ni contratos

  Antecedente:
    Dado que las tablas actuales se llaman `cursos_participantes` y `cursos_instructores`
    Y que los datos locales deben conservarse
    Y que los folios, constancias y verificaciones no deben cambiar

  Escenario: La tabla de inscripciones adopta el nombre convencional
    Cuando se aplica el renombre de tablas pivote
    Entonces existe la tabla curso_participante
    Y ya no existe la tabla cursos_participantes

  Escenario: La tabla de asignaciones adopta el nombre convencional
    Cuando se aplica el renombre de tablas pivote
    Entonces existe la tabla curso_instructor
    Y ya no existe la tabla cursos_instructores

  Escenario: Las inscripciones existentes se conservan
    Dado un participante inscrito en un curso con calificación y folio
    Cuando se aplica el renombre de tablas pivote
    Entonces la inscripción conserva su calificación y su folio
    Y la relación con el curso y el participante sigue vigente

  Escenario: Las asignaciones de instructor existentes se conservan
    Dado un instructor asignado a un curso con su número de registro
    Cuando se aplica el renombre de tablas pivote
    Entonces la asignación conserva su número de registro
    Y la relación con el curso y el instructor sigue vigente

  Escenario: Las claves foráneas siguen protegiendo la integridad
    Dado un curso con participantes e instructores asignados
    Cuando se elimina el curso
    Entonces sus inscripciones y asignaciones se eliminan en cascada

  Escenario: La reversión restaura el esquema anterior
    Dado un esquema con las tablas pivote renombradas
    Cuando se revierte el renombre
    Entonces vuelven a existir cursos_participantes y cursos_instructores
    Y los datos siguen disponibles

  Escenario: La verificación pública sigue encontrando la inscripción
    Dado un participante acreditado con folio en la tabla renombrada
    Cuando se verifica su folio
    Entonces el documento se reconoce como válido
