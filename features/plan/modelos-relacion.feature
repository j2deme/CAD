# language: es
Característica: Los modelos de relación usan las tablas convencionales
  Los modelos `CursoParticipante` y `CursoInstructor` siguen la convención
  de clases y sus tablas físicas usan el nombre singular que Laravel infiere
  para una relación muchos a muchos. Los contratos de URL y folios no cambian.

  Antecedente:
    Dado que las tablas físicas se llaman `curso_participante` y `curso_instructor`
    Y que el estado de la base de datos ya está estabilizado
    Y que la aplicación tiene datos locales que no deben recrearse

  Escenario: La inscripción resuelve su tabla convencional
    Dado un modelo de inscripción llamado CursoParticipante
    Cuando Eloquent resuelve su tabla
    Entonces usa curso_participante

  Escenario: La asignación de instructor resuelve su tabla convencional
    Dado un modelo de asignación llamado CursoInstructor
    Cuando Eloquent resuelve su tabla
    Entonces usa curso_instructor

  Escenario: La calificación por instructor sigue guardando en el registro correcto
    Dado un registro de curso e instructor existente
    Cuando un instructor guarda una calificación desde su formulario
    Entonces la calificación se guarda en ese registro
    Y la URL de la acción no cambia

  Escenario: La constancia y la verificación siguen encontrando registros
    Dado un participante inscrito con número de registro
    Cuando se genera su constancia o se verifica su folio
    Entonces se encuentra la misma inscripción que antes del renombre

  Escenario: La suite de esquema reconoce los modelos renombrados
    Dado que los modelos declaran sus tablas físicas
    Cuando se ejecuta la verificación de modelos contra el esquema
    Entonces cada modelo apunta a una tabla existente
    Y sus atributos asignables existen en esa tabla
