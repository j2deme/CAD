# language: es
Característica: Respuesta de encuestas de cursos en el comportamiento actual
  Como participante inscrito
  Quiero enviar la encuesta de un curso
  Para registrar mi evaluación de la capacitación

  Escenario: Consultar una encuesta si está inscrito
    Dado que la persona tiene perfil de participante y está inscrita en el curso
    Cuando solicita el formulario
    Entonces el formulario se presenta si no existe respuesta previa

  Escenario: Consultar una encuesta sin inscripción
    Dado que la persona no está inscrita en el curso
    Cuando solicita el formulario
    Entonces la plataforma informa que no está inscrita

  Escenario: Consultar una encuesta ya respondida
    Dado que la persona ya respondió para ese curso
    Cuando vuelve a solicitar el formulario
    Entonces recibe un aviso y vuelve al detalle del curso

  Escenario: Enviar una encuesta
    Dado que la persona inscrita tiene una encuesta pendiente de respuesta
    Cuando envía sus respuestas
    Entonces la plataforma guarda las respuestas y confirma la operación

  Escenario: Abrir encuesta desde un curso no terminado
    Dado que la persona está inscrita en un curso activo
    Cuando solicita directamente el formulario
    Entonces el proceso de formulario no vuelve a comprobar que el curso esté terminado
