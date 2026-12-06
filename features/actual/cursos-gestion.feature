# language: es
# Radiografía descriptiva basada en rutas, CursoController e InstructorController. Los permisos de pantalla y de operación pueden diferir.
Característica: Gestión y evaluación de cursos en el comportamiento actual
  Como persona involucrada en la capacitación
  Quiero conocer cómo se gestionan y evalúan los cursos
  Para revisar el proceso y los roles que intervienen

  Escenario: Consultar cursos asignados al instructor
    Dado que un usuario tiene rol y perfil de instructor
    Cuando consulta sus cursos como instructor
    Entonces se muestran los cursos a los que está asignado

  Escenario: Registrar la calificación de un participante
    Dado que un instructor registra una calificación de un curso
    Cuando guarda una calificación válida de 70 o más
    Entonces el participante queda marcado como acreditado

  Escenario: Registrar una calificación inferior a 70
    Dado que un instructor registra una calificación de un curso
    Cuando guarda una calificación válida inferior a 70
    Entonces el participante queda marcado como no acreditado

  Escenario: Marcar un curso como terminado
    Dado que un curso está registrado
    Cuando administración o CAD lo marca como terminado
    Entonces el curso cambia al estado terminado

  Escenario: Marcar un curso como iniciado
    Dado que un curso está registrado
    Cuando administración o CAD lo marca como iniciado
    Entonces el curso cambia al estado activo

  Escenario: Consultar la gestión de cursos
    Dado que el usuario tiene un rol de administración, CAD, jefatura de departamento o subdirección académica
    Cuando consulta la lista general de cursos
    Entonces puede ver los cursos registrados

  Escenario: Registrar y modificar cursos
    Dado que el usuario tiene un rol de administración o CAD
    Cuando gestiona un curso
    Entonces puede acceder a las operaciones de registro y modificación de cursos
