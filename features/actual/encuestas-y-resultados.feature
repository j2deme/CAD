# language: es
Característica: Encuestas de cursos y resultados en el comportamiento actual
  Como participante inscrito o responsable de consultar resultados
  Quiero enviar o revisar una encuesta
  Para registrar la evaluación de un curso

  Escenario: Abrir encuesta con perfil e inscripción
    Dado que la persona tiene perfil de participante y está inscrita en el curso
    Cuando solicita el formulario de encuesta
    Entonces el formulario se muestra si todavía no existe una respuesta

  Escenario: Rechazar encuesta sin inscripción
    Dado que la persona no está inscrita en el curso
    Cuando solicita el formulario de encuesta
    Entonces se le informa que no está inscrita

  Escenario: Avisar que la encuesta ya fue contestada
    Dado que existe una respuesta de esa persona para el curso
    Cuando vuelve a solicitar el formulario
    Entonces recibe un aviso y vuelve al detalle del curso

  Escenario: Consultar resultados desde la función disponible
    Dado que la persona tiene rol de administración o CAD
    Cuando consulta los resultados de un curso
    Entonces la plataforma presenta las respuestas agrupadas y el conteo por departamento

  Escenario: Otras condiciones internas de consulta de resultados
    Dado que una persona tiene rol de subdirección, instructor asignado o jefatura del departamento del curso
    Cuando intenta usar la función de resultados disponible
    Entonces el recorrido de entrada observado sigue restringido a administración o CAD
