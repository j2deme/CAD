# language: es
Feature: Solicitudes de curso del jefe de departamento
  Como jefe de departamento
  Quiero registrar y consultar las necesidades de capacitación de mi departamento
  Para que el área de capacitación programe cursos acordes a esas necesidades

  Background:
    Given existe el departamento "Ciencias Químicas y Bioquímicas"
    And un usuario es jefe de ese departamento

  Scenario: Registrar una solicitud con el departamento del jefe
    Given el jefe cuenta con los datos completos de una solicitud de curso
    When el jefe registra la solicitud
    Then la solicitud queda asociada al departamento "Ciencias Químicas y Bioquímicas"
    And la solicitud queda a nombre del jefe

  Scenario: El jefe consulta el detalle de su solicitud
    Given el jefe tiene una solicitud registrada
    When el jefe abre el detalle de la solicitud
    Then el sistema muestra el solicitante y el departamento
    And el sistema no presenta errores de vista

  Scenario: El jefe no puede consultar solicitudes ajenas
    Given existe una solicitud registrada por otro usuario
    When el jefe intenta abrir el detalle de esa solicitud
    Then el sistema le niega el acceso
    And la solicitud permanece sin cambios

  Scenario: El jefe no puede eliminar solicitudes ajenas
    Given existe una solicitud registrada por otro usuario
    When el jefe intenta eliminar esa solicitud
    Then el sistema le niega la eliminación
    And la solicitud permanece registrada

  Scenario: El jefe elimina su propia solicitud
    Given el jefe tiene una solicitud registrada
    When el jefe elimina la solicitud
    Then la solicitud deja de existir

  Scenario: Sin departamento no se registra la solicitud
    Given el jefe no tiene departamento asignado
    When el jefe intenta registrar una solicitud
    Then el sistema rechaza el registro
    And muestra el motivo al jefe

  Scenario: El administrador convierte una solicitud en curso
    Given existe una solicitud pendiente del departamento "Ciencias Químicas y Bioquímicas"
    When el administrador abre el registro de curso desde la solicitud
    Then el formulario preselecciona el departamento de la solicitud
    And al guardar el curso la solicitud queda marcada como aceptada
