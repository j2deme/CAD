# language: es
Feature: Asignación de jefes de departamento
  Como administrador de capacitación
  Quiero asignar y mantener actualizado al jefe de cada departamento
  Para que los jefes ejerzan sus funciones sobre el departamento correcto

  Background:
    Given existe el rol "Jefe departamento"
    And existe el departamento "Agronomía"

  Scenario: Asignar un jefe desde el módulo de departamentos
    Given un usuario con rol "Jefe departamento" sin departamento asignado
    When el administrador asigna al usuario como jefe de "Agronomía"
    Then el departamento muestra al usuario como su jefe
    And el usuario queda adscrito a "Agronomía"

  Scenario: Asignar departamento a un jefe desde el módulo de usuarios
    Given un usuario con rol "Jefe departamento" adscrito a "Ciencias Básicas"
    And "Agronomía" no tiene jefe asignado
    When el administrador cambia la adscripción del usuario a "Agronomía"
    Then "Agronomía" muestra al usuario como su jefe
    And "Ciencias Básicas" queda sin jefe asignado

  Scenario: Un jefe no puede encabezar dos departamentos
    Given "Agronomía" tiene como jefe a un usuario
    And existe otro departamento "Industrial" sin jefe
    When el administrador intenta asignar al mismo usuario como jefe de "Industrial"
    Then el sistema rechaza la asignación
    And "Agronomía" conserva a su jefe

  Scenario: El jefe accede a sus funciones de solicitud de cursos
    Given un usuario es jefe del departamento "Agronomía"
    When el jefe inicia sesión
    Then puede acceder a "Solicitar curso" y "Mis solicitudes"
    And el sistema no le niega el acceso por permisos

  Scenario: Un departamento con jefe no se elimina accidentalmente
    Given el departamento "Agronomía" tiene un jefe asignado
    When el administrador intenta eliminar el departamento
    Then el sistema rechaza la eliminación
    And muestra el motivo al administrador

  Scenario: El índice tolera jefes sin datos personales
    Given un departamento tiene un jefe sin datos personales registrados
    When el administrador consulta el listado de departamentos
    Then el listado se muestra sin errores
    And el jefe aparece como "Sin datos"
