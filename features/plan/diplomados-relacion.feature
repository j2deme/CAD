# language: es
Característica: Las solicitudes de diplomado usan nombres de dominio
  Como responsable de la base de datos
  Quiero que las tablas de participantes e instructores de diplomado tengan
  nombres consistentes con las tablas de curso
  Para que el esquema describa la relación real sin perder datos ni contratos

  Antecedente:
    Dado que las tablas actuales se llaman `solicitud_docentes` y `solicitud_instructores`
    Y que conservan columnas heredadas de cuando eran solicitudes de curso
    Y que la aplicación tiene datos locales que no deben recrearse

  Escenario: Las tablas adoptan la convención de diplomado
    Cuando se aplica el renombre de solicitudes de diplomado
    Entonces existe la tabla diplomado_participante
    Y existe la tabla diplomado_instructor
    Y ya no existen solicitud_docentes ni solicitud_instructores

  Escenario: Los modelos resuelven las tablas nuevas
    Dado el modelo DiplomadoParticipante
    Y el modelo DiplomadoInstructor
    Cuando Eloquent resuelve sus tablas
    Entonces usan diplomado_participante y diplomado_instructor

  Escenario: Las solicitudes existentes conservan sus datos
    Dado un participante con una solicitud aprobada y folio
    Y un instructor con una solicitud aprobada y folio
    Cuando se aplica el renombre
    Entonces ambas solicitudes conservan su estatus, su folio y sus cartas
    Y la relación con el diplomado y la persona sigue vigente

  Escenario: El comentario heredado conserva su texto
    Dado una solicitud con comentarios
    Cuando se aplica el renombre
    Entonces el texto aparece en comentario_revision

  Escenario: Las columnas heredadas de curso desaparecen
    Cuando se aplica el renombre
    Entonces las tablas ya no tienen status, user_id ni curso_id

  Escenario: Una persona no se repite en el mismo diplomado
    Dado un participante ya solicitado en un diplomado
    Cuando intenta solicitar el mismo diplomado otra vez
    Entonces no se crea una segunda solicitud
    Y se indica que ya la solicitó

  Escenario: La misma persona puede estar en diplomados distintos
    Dado un participante con una solicitud en un diplomado
    Cuando solicita otro diplomado
    Entonces ambas solicitudes existen

  Escenario: La verificación pública sigue encontrando las solicitudes
    Dado un folio de participante o instructor aprobado
    Cuando se verifica su folio
    Entonces el documento se reconoce como válido

  Escenario: La reversión restaura el esquema anterior
    Dado un esquema con las tablas renombradas
    Cuando se revierte el lote
    Entonces vuelven a existir solicitud_docentes y solicitud_instructores
    Y los comentarios vuelven a la columna comentarios
