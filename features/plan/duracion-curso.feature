# language: es
Característica: Duración de un curso interno
  Como responsable de cursos y capacitación
  Quiero registrar la duración de un curso en horas enteras
  Para que la ficha del curso tenga un dato confiable y comparable

  Antecedente:
    Dado que la duración de un curso se expresa en horas enteras
    Y que el rango admitido va de 1 a 500 horas

  Escenario: Registrar un curso con una duración regular
    Dado un curso por registrar con duración de 250 horas
    Cuando se guarda el curso
    Entonces el curso conserva una duración de 250 horas

  Escenario: Registrar un curso en el límite máximo
    Dado un curso por registrar con duración de 500 horas
    Cuando se guarda el curso
    Entonces el curso conserva una duración de 500 horas

  Escenario: Rechazar una duración mayor al límite
    Dado un curso por registrar con duración de 501 horas
    Cuando se intenta guardar el curso
    Entonces el curso no se registra
    Y se indica que la duración debe estar entre 1 y 500 horas

  Escenario: Rechazar una duración menor a una hora
    Dado un curso por registrar con duración de 0 horas
    Cuando se intenta guardar el curso
    Entonces el curso no se registra
    Y se indica que la duración debe estar entre 1 y 500 horas

  Escenario: Rechazar una duración que no es un número entero
    Dado un curso por registrar con una duración escrita como texto
    Cuando se intenta guardar el curso
    Entonces el curso no se registra
    Y se indica que la duración debe ser un número entero

  Escenario: Actualizar la duración de un curso existente
    Dado un curso registrado con duración de 100 horas
    Cuando se cambia su duración a 180 horas
    Entonces el curso conserva una duración de 180 horas

  Escenario: Rechazar una duración fuera de rango al actualizar
    Dado un curso registrado con duración de 180 horas
    Cuando se intenta cambiar su duración a 501 horas
    Entonces el curso conserva una duración de 180 horas
    Y se indica que la duración debe estar entre 1 y 500 horas
