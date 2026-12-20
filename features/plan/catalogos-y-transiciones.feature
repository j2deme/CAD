# language: es
Característica: Catálogos de dominio y transiciones de capacitación
  Como coordinación académica
  Quiero que los valores y cambios de estado respeten el significado acordado
  Para conservar expedientes consistentes durante la operación

  Escenario: Aceptar una DNC al asociar un curso
    Dado que una solicitud DNC está pendiente
    Cuando coordinación registra el curso correspondiente
    Entonces la solicitud queda aceptada y vinculada únicamente al curso que la atiende

  Escenario: No negar una DNC que ya fue resuelta
    Dado que una solicitud DNC está aceptada o negada
    Cuando coordinación intenta negarla nuevamente
    Entonces el estatus no cambia

  Escenario: Respetar los catálogos de cursos y diplomados
    Dado que los tipos y clases tienen catálogos aprobados
    Cuando se registra un curso o diplomado
    Entonces se rechazan valores ajenos a su catálogo

  Escenario: Seguir el ciclo de calificaciones
    Dado que el instructor captura calificaciones en un curso sin calificar
    Cuando las sube a coordinación
    Entonces el estado pasa a calificaciones cargadas
    Y coordinación puede entregarlas a participantes o devolverlas al instructor

  Escenario: No volver a revisar una capacitación externa resuelta
    Dado que una capacitación externa está validada o rechazada
    Cuando coordinación intenta cambiar su decisión o folio
    Entonces el estado y el folio se conservan

  Escenario: Resolver una solicitud de diplomado una sola vez
    Dado que una solicitud de participante o instructor fue aceptada o negada
    Cuando coordinación intenta tomar una segunda decisión
    Entonces el estatus conserva su decisión final
