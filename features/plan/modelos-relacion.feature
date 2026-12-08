# language: es
Característica: Renombrar los modelos de relación sin tocar sus tablas
  Los modelos `cursos_participante` y `cursos_instructore` no siguen la
  convención de nombres de clase. Se renombran a `CursoParticipante` y
  `CursoInstructor` conservando las tablas físicas y los contratos de URL.

  Antecedente:
    Dado que las tablas físicas se llaman `cursos_participantes` y `cursos_instructores`
    Y que el estado de la base de datos ya está estabilizado
    Y que la aplicación tiene datos locales que no deben recrearse

  Escenario: La inscripción conserva su tabla al renombrar el modelo
    Dado un modelo de inscripción renombrado a CursoParticipante
    Cuando Eloquent resuelve su tabla
    Entonces usa cursos_participantes
    Y no se crea ni renombra ninguna tabla en la base de datos

  Escenario: La asignación de instructor conserva su tabla al renombrar el modelo
    Dado un modelo de asignación renombrado a CursoInstructor
    Cuando Eloquent resuelve su tabla
    Entonces usa cursos_instructores
    Y no se crea ni renombra ninguna tabla en la base de datos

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
