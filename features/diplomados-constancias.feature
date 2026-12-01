# language: es
Feature: Gestión de diplomados y emisión de constancias
  Como área de capacitación
  Quiero registrar diplomados, módulos y solicitudes de inscripción
  Para que los participantes e instructores obtengan su constancia verificable

  Background:
    Given existe un usuario con rol administrativo
    And existe al menos un instructor registrado

  Scenario: Registrar un diplomado
    Given el administrador captura los datos completos de un diplomado
    When el administrador guarda el diplomado
    Then el diplomado aparece en el listado de diplomados registrados
    And el diplomado conserva sus fechas de oferta y de realización

  Scenario: Registrar un módulo de un diplomado
    Given existe un diplomado registrado
    And existe un instructor aceptado para ese diplomado
    When el administrador registra un módulo
    Then el módulo queda asociado al diplomado
    And se crea una calificación pendiente por cada participante aceptado

  Scenario: Aceptar la solicitud de un participante
    Given existe una solicitud de participante pendiente
    When el administrador acepta la solicitud
    Then la solicitud queda con estatus aceptada
    And el participante queda habilitado para recibir constancia

  Scenario: El participante solicita inscribirse a un diplomado
    Given el diplomado está dentro de su periodo de oferta
    And el participante adjunta su carta compromiso en PDF
    When el participante envía la solicitud
    Then la solicitud queda registrada como pendiente

  Scenario: Emitir la constancia de un participante
    Given existe un participante aceptado en un diplomado
    When el administrador genera la constancia
    Then el sistema produce un PDF con los datos del participante y del diplomado
    And el PDF incluye un número de registro único

  Scenario: Emitir la constancia de un diplomado sin datos personales
    Given existe un participante aceptado sin datos generales capturados
    When el administrador intenta generar la constancia
    Then el sistema muestra un mensaje claro en lugar de un error interno

  Scenario: Un usuario sin perfil de participante no puede consultar sus diplomados
    Given un usuario sin registro de participante
    When el usuario abre sus diplomados en curso
    Then el sistema le indica que no tiene perfil de participante

  Scenario: Un usuario sin perfil de instructor no puede consultar sus diplomados
    Given un usuario sin registro de instructor
    When el usuario abre sus diplomados como instructor
    Then el sistema le indica que no tiene perfil de instructor
