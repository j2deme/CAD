# language: es
Característica: Las solicitudes de diplomado exigen diplomado y persona
  Como responsable de la base de datos
  Quiero que toda solicitud de diplomado tenga diplomado y persona
  Para que el índice único proteja de verdad y no existan solicitudes huérfanas

  Antecedente:
    Dado que las columnas diplomado_id y participante_id o instructor_id eran nulables
    Y que las claves foráneas usaban SET NULL
    Y que el índice único no puede proteger filas con NULL

  Escenario: Una solicitud no puede quedar sin diplomado ni sin persona
    Cuando se intenta guardar una solicitud sin diplomado o sin persona
    Entonces la base de datos rechaza la operación

  Escenario: Borrar un diplomado con solicitudes se bloquea
    Dado un diplomado con una solicitud registrada
    Cuando se intenta eliminar el diplomado
    Entonces la operación se rechaza
    Y la solicitud sigue existiendo

  Escenario: Borrar un diplomado sin solicitudes funciona
    Dado un diplomado sin solicitudes
    Cuando se elimina el diplomado
    Entonces el diplomado desaparece

  Escenario: Borrar una persona elimina sus solicitudes
    Dado un participante o instructor con una solicitud
    Cuando se elimina la persona
    Entonces su solicitud también desaparece

  Escenario: El índice único sigue vigente
    Dado un participante ya solicitado en un diplomado
    Cuando intenta solicitar el mismo diplomado otra vez
    Entonces no se crea una segunda solicitud

  Escenario: La reversión restaura la nulabilidad y SET NULL
    Dado un esquema con las columnas obligatorias
    Cuando se revierte el lote
    Entonces diplomado_id y la persona vuelven a ser nulables
    Y las claves foráneas vuelven a SET NULL
