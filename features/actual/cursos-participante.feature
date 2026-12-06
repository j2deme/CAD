# language: es
# Radiografía descriptiva basada en CursoParticipanteController, CursoController y la vista de cursos inscritos. No es una aprobación de estas reglas.
Característica: Cursos del participante en el comportamiento actual
  Como participante
  Quiero conocer cómo se muestran mis cursos e inscripciones
  Para revisar las reglas que aplica actualmente la plataforma

  Escenario: Consultar cursos disponibles
    Dado que el usuario tiene perfil de participante
    Cuando consulta los cursos disponibles
    Entonces se muestran cursos activos en los que no está inscrito y que tienen cupo

  Escenario: Consultar cursos inscritos activos
    Dado que el participante está inscrito en un curso con estado activo
    Cuando consulta sus cursos cursando
    Entonces el curso aparece en la lista sin comparar sus fechas con la fecha actual

  Escenario: Consultar cursos inscritos terminados
    Dado que el participante está inscrito en un curso marcado como terminado
    Cuando consulta sus cursos terminados
    Entonces el curso aparece en la lista de terminados

  Escenario: Cancelar una inscripción mostrada como activa
    Dado que una inscripción aparece en cursos cursando
    Cuando el participante selecciona salir del curso y confirma
    Entonces se elimina la inscripción sin una comprobación de fechas en esa operación

  Escenario: Inscribirse en un curso sin cupo
    Dado que un curso alcanzó su límite de participantes
    Cuando un participante intenta inscribirse
    Entonces la inscripción se rechaza por falta de cupo

  Escenario: Instructor intenta inscribirse en su propio curso
    Dado que un instructor imparte un curso
    Cuando intenta inscribirse en ese curso como participante
    Entonces la inscripción se rechaza

  Escenario: Consultar cursos sin perfil de participante
    Dado que un usuario no tiene perfil de participante
    Cuando consulta sus cursos cursando
    Entonces se le informa que necesita ese perfil

  Escenario: Contestar nuevamente una encuesta
    Dado que un participante inscrito ya contestó la encuesta de un curso
    Cuando abre nuevamente la encuesta
    Entonces se le informa que ya fue contestada
