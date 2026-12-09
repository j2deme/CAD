# language: es
Característica: Los modelos de la aplicación usan nombres consistentes
  Como responsable de la plataforma
  Quiero que los modelos y sus datos mantengan una nomenclatura consistente
  Para que el mantenimiento sea predecible sin alterar los datos ni los flujos existentes

  Antecedente:
    Dado que la base de datos ya está estabilizada y conserva los datos locales
    Y que las tablas físicas no cambian en este lote
    Y que los contratos de rutas, folios y verificaciones se mantienen

  Escenario: Consultar los datos generales de una persona
    Dado una persona registrada con datos generales
    Cuando una persona autorizada consulta su ficha
    Entonces ve los mismos datos generales que antes

  Escenario: Registrar una cuenta con sus datos generales
    Dado que se captura una cuenta nueva
    Cuando se guardan sus datos generales
    Entonces la cuenta y sus datos quedan disponibles

  Escenario: Consultar calificaciones de módulos
    Dado un participante con calificaciones de módulos
    Cuando un instructor consulta el detalle del diplomado
    Entonces ve las mismas calificaciones registradas

  Escenario: Registrar y consultar una encuesta
    Dado un participante que responde una encuesta
    Cuando la encuesta se guarda
    Entonces la respuesta queda disponible para consulta

  Escenario: Consultar el historial de una cuenta
    Dado una cuenta con historial de tipo y estatus
    Cuando se consulta su historial
    Entonces se conservan los mismos registros

  Escenario: Asignar roles a una cuenta
    Dado una cuenta con roles asignados
    Cuando se consulta su acceso
    Entonces conserva los mismos roles

  Escenario: Consultar cursos por periodo
    Dado un periodo con cursos asociados
    Cuando una persona autorizada consulta los cursos del periodo
    Entonces ve los mismos cursos

  Escenario: Preparar datos de demostración
    Dado un entorno aislado sin datos
    Cuando se ejecutan los sembradores de la aplicación
    Entonces las cuentas, roles y datos generales se crean una sola vez

  Escenario: Conservar folios y verificaciones
    Dado un curso con constancias emitidas
    Cuando se actualiza la nomenclatura interna
    Entonces los folios y las verificaciones siguen resolviendo igual
