# language: es
Característica: Preservar datos durante la estandarización
  Como responsable de la plataforma
  Quiero nombres claros y consistentes para los datos
  Para mantener la aplicación sin perder información ni alterar sus reglas

  Escenario: Conservar el teléfono institucional registrado
    Dado que una persona tiene registrado un teléfono institucional
    Cuando se actualiza la estructura de sus datos
    Entonces el teléfono institucional sigue disponible sin cambios

  Escenario: Conservar la ausencia de teléfono institucional
    Dado que una persona no tiene registrado un teléfono institucional
    Cuando se actualiza la estructura de sus datos
    Entonces el teléfono institucional continúa siendo opcional

  Escenario: Revertir el cambio de nomenclatura
    Dado que se actualizó la estructura de los datos de una persona
    Cuando se revierte el cambio de nomenclatura
    Entonces su teléfono institucional permanece sin cambios

  Escenario: Conservar las fechas de un curso
    Dado que un curso tiene fecha de inicio y de término
    Cuando se actualiza la estructura de sus datos
    Entonces ambas fechas siguen disponibles sin cambios

  Escenario: Consultar y exportar un curso con sus fechas
    Dado que un curso tiene fecha de inicio y de término
    Cuando una persona autorizada consulta o exporta el curso
    Entonces ve las mismas fechas registradas

  Escenario: Evitar atributos que no existen en los datos
    Dado que un modelo declara atributos asignables
    Cuando se revisa la estructura de la base
    Entonces todos los atributos declarados existen

  Escenario: Conservar la asignación de instructores
    Dado que un curso tiene instructores asignados
    Cuando se actualiza la estructura de sus datos
    Entonces las asignaciones siguen disponibles sin cambios

  Escenario: Consultar un módulo con su instructor
    Dado que un módulo tiene un instructor asignado
    Cuando una persona autorizada consulta el módulo
    Entonces ve el instructor correcto

  Escenario: Conservar el comentario de revisión de una capacitación externa
    Dado que una capacitación externa tiene un comentario de revisión
    Cuando se actualiza la estructura de sus datos
    Entonces el comentario sigue disponible sin cambios

  Escenario: Guardar y mostrar un comentario de revisión
    Dado que una persona autorizada revisa una capacitación externa
    Cuando guarda un comentario
    Entonces el comentario se conserva y se muestra en la revisión

  Escenario: Consultar capacitaciones externas después del renombre
    Dado que existen capacitaciones externas registradas
    Cuando se actualiza el nombre de la tabla que las almacena
    Entonces las capacitaciones siguen disponibles para revisión

  Escenario: Registrar un curso con su número de registro
    Dado que una persona autorizada captura un curso
    Cuando indica su número de registro
    Entonces el curso conserva ese número al guardarse y actualizarse
